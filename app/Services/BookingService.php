<?php

namespace App\Services;

use App\Enums\ListingPrices;
use App\Events\ConfirmedBooking;
use App\Models\User;
use App\Models\Booking;
use App\Models\Listing;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Auth\AuthenticationException;
use App\Notifications\BookingPendingNotification;
use App\Notifications\BookingConfirmedNotification;
use App\Http\Requests\InitiateBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\BookingStatusEnum;
use App\Payment\PaymentProviderEnum;
use App\Traits\FileUtils;
use App\Traits\Pager;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BookingService
{

    use Pager, FileUtils;

    public const INSTANT_BOOKING = 'instant booking';
    public const SECURITY_DEPOSIT = 'security deposit';
    public const TOTAL_PRICE = 'total price';
    public const RENT = 'rent';
    public const FEE = 'fee';

    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly RefundService $refundService,
    ) {}

    public function fetchBookings(int $page = 1, int $perPage = 20)
    {
        $user = $this->getGuest();

        $pagedBookings = $user->bookings()->with('listing:id,name', 'payments:id,amount')
            ->orderBy('created_at', 'desc')
            ->paginate(perPage: $perPage, page: $page);

        return $this->pageResults($pagedBookings, fn(Booking $booking) => new BookingResource($booking));
    }

    protected function getGuest(): User|null
    {
        $guest = Auth::guard('api')->user();
        throw_if(!$guest, new AuthenticationException());
        return $guest;
    }

    public function calculateDiscount(Listing $listing, array $data, ?User $guest): array
    {
        $discounts = $listing->activeDiscounts()->get();
        $checkInDate = new Carbon($data['checkInDate']);
        $checkOutDate = new Carbon($data['checkOutDate']);
        $numOfNights = $checkInDate->diffInDays($checkOutDate);

        $discountAmount = 0;
        foreach ($discounts as $discount) {
            $discountAmount += $discount->getDiscountAmount($listing, $numOfNights, $guest, $data['couponCode'] ?? null);
        }

        $totalPrice = $numOfNights * $listing->getPrice();
        $discountedPrice = $totalPrice - $discountAmount;

        $serviceChargePercent = config('app.service_charge');
        $serviceCharge = $totalPrice * $serviceChargePercent;

        $cautionDeposit = $listing->getSetting(ListingPrices::CAUTION_DEPOSIT->value)?->value ?? 0;

        return [
            'totalAmount' => $totalPrice,
            'discount' => $discountAmount,
            'discountedAmount' => $discountedPrice,
            'serviceCharge' => $serviceCharge,
            'cautionDeposit' => $cautionDeposit,
            'totalPayable' => $discountedPrice + $serviceCharge + $cautionDeposit,
        ];
    }

    private function getOrCreateUser(array $data, ?User $user): User
    {
        if ($user) {
            return $user;
        }

        $user = User::where('email', $data['email'])->first();
        if (!$user) {
            $user = User::create([
                'first_name' => $data['firstName'],
                'last_name' => $data['lastName'],
                'email' => $data['email'],
                'password' => bcrypt(Str::random(8)),
            ]);
        }

        return $user;
    }

    public function initiateBooking(Listing $listing, InitiateBookingRequest $request, ?User $user)
    {
        if (!$listing->isAvailable($request->checkInDate, $request->checkOutDate)) {
            throw new \Exception("Listing is not available at this time", 422);
        }

        $isNotLoggedIn = !$user;

        $user = $this->getOrCreateUser($request->user, $user);

        try {
            DB::beginTransaction();
            $checkInDate = new Carbon($request->checkInDate);
            $checkOutDate = new Carbon($request->checkOutDate);
            $numOfNights = $checkInDate->diffInDays($checkOutDate);

            $nightsCheck = $listing->checkNumberOfNights($numOfNights);

            if (!$nightsCheck['valid']) {
                throw new \Exception("
                    Number of nights is not allowed.
                    Minimum nights: {$nightsCheck['min']}, maximum nights: {$nightsCheck['max']}
                    ", 422);
            }

            $calculatedAmounts = $this->calculateDiscount($listing, $request->all(), $user);

            $paymentInfo = $this->paymentService->createPayment(
                $user,
                $listing,
                $numOfNights,
                $calculatedAmounts['totalPayable'],
                PaymentProviderEnum::from($request->paymentProvider)
            );

            $payment = $paymentInfo['paymentLog'];

            $booking = Booking::create([
                'id' => (string) Str::ulid(),
                'user_id' => $user->id,
                'listing_id' => $listing->id,
                'check_in_date' => $request->checkInDate,
                'check_out_date' => $request->checkOutDate,
                'initial_price' => $calculatedAmounts['totalAmount'],
                'discount' => $calculatedAmounts['discount'],
                'service_charge' => $calculatedAmounts['serviceCharge'],
                'caution_deposit' => $calculatedAmounts['cautionDeposit'],
                'total_price' => $calculatedAmounts['totalPayable'],
                'status' => 'PENDING',
                'adult_count' => $request->adults,
                'child_count' => $request->children ?? 0,
                'infant_count' => $request->infants ?? 0,
                'pet_count' => $request->pets ?? 0,
                'total_guests' => $request->totalGuests,
            ]);
            $booking->payments()->attach($payment->id);

            DB::commit();

            $return = compact('booking', 'paymentInfo');

            if ($isNotLoggedIn) {
                $token = Auth::login($user);
                $return['token'] = $token;
                $return['user'] = $user;
            }

            return $return;
        } catch (\Exception $e) {
            logger($e->getMessage(), $e->getTrace());
            DB::rollBack();
            throw $e;
        }
    }

    public function fetchBooking(Booking $booking)
    {
        $booking->load(['listing' => ['media', 'settings'], 'payments', 'guest']);
        $booking->listing->images = $booking->listing?->media->map(function ($media) use ($booking) {
            return $this->getSignedUrl(
                key: "property_image_{$booking->listing_id}_{$media->id}",
                filePath: $media->filepath,
                durationInMins: 60
            );
        });
        return $booking;
    }

    public function completeBooking(Booking $booking, string $reference)
    {
        $paymentInfo = $this->paymentService->verifyPayment($reference);

        if ($paymentInfo->status !== 'success') {
            throw new \Exception("Payment verification failed", 422);
        }

        $listing = Listing::findOrFail($booking->listing_id);
        $allowInstantBooking = $listing->allowInstantBooking();
        $booking->status = $allowInstantBooking ? 'CONFIRMED' : 'AWAITING_CONFIRMATION';
        $booking->save();

        if ($allowInstantBooking) {
            $listing->host->notify(new BookingConfirmedNotification($booking));
            $booking->guest->notify(new BookingConfirmedNotification($booking));
            ConfirmedBooking::dispatch($booking);
        } else {
            $listing->host->notify(new BookingPendingNotification($booking));
        }
        $booking->load('listing', 'payments');
        return $booking;
    }

    public function cancelBooking(Booking $booking)
    {
        $data = ['status' => BookingStatusEnum::CANCELLED->value];
        $booking->update($data);
        $this->refundService->recordRefund($booking);
        return $booking;
    }

    protected function fetchListingDeposit(Listing $listing)
    {
        $value = $listing->settings()
            ->where('name', static::SECURITY_DEPOSIT)
            ->orderByDesc('created_at')
            ->value('value');
        return intval($value);
    }

    protected function fetchListingRents(Listing $listing)
    {
        $value = 0;
        $rents = $listing->settings()->where('name', 'LIKE', '%' . static::RENT . '%')->orderByDesc('created_at')->pluck('value');
        $rents->map(fn($rent) => $value += intval($rent));
        return $value;
    }

    protected function fetchListingFees(Listing $listing)
    {
        $value = 0;
        $fees = $listing->settings()->where('name', 'LIKE', '%' . static::FEE . '%')->orderByDesc('created_at')->pluck('value');
        $fees->map(fn($fee) => $value += intval($fee));
        return $value;
    }

    public function bookRoom(Booking $booking, array $data)
    {
        $ids = [];
        foreach ($data as $room_id) {
            $ids[$room_id] = ['id' => Str::ulid()->toString()];
        }
        $booking->rooms()->sync($ids);
    }

    public function fetchListing(string $listing_id)
    {
        return Listing::findOrFail($listing_id);
    }

    public function canConfirmInstantly(Booking $booking)
    {
        if ($booking->listing->settings()->where('name', static::INSTANT_BOOKING)->value('value')) {
            $booking->status = 'CONFIRMED';
            return $booking->save();
        }
        return false;
    }
}
