<?php

namespace App\Services;

use App\Http\Requests\SearchPropertiesRequest;
use App\Http\Resources\ListingResource;
use App\IpResolver\IPLocationProviderFactory;
use App\IpResolver\IPLocationProviders;
use App\Models\Listing;
use App\Models\User;
use App\Traits\FileUtils;
use App\Traits\Pager;
use Illuminate\Http\Request;

class PropertyService
{
    use FileUtils, Pager;

    public function __construct() {}

    public function fetchProperties(Request $request): array
    {
        $query = Listing::filter($request)
            ->with(['media', 'settings'])
            ->when($request->search, function ($query) use ($request) {
                $search = $request->search;
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('description', 'LIKE', "%{$search}%")
                        ->orWhere('city', 'LIKE', "%{$search}%");
                });
            })
            ->when(auth()->check(), fn($query) => $query->withCount([
                'favouritedBy' => fn($query) => $query->where('user_id', auth()->id())
            ]));

        $pagedProperties = $query->paginate(
            page: $request->get('page', 1),
            perPage: $request->get('perPage', 20)
        );

        return $this->pageResults($pagedProperties, function (Listing $listing) {
            $listing->images = $listing->media->map(function ($media) use ($listing) {
                return $this->getSignedUrl(
                    key: "property_image_{$listing->id}_{$media->id}",
                    filePath: $media->filepath,
                    durationInMins: 60
                );
            });
            return ListingResource::makeProperty($listing);
        });
    }

    public function searchProperties(SearchPropertiesRequest $request): array
    {
        // $IpLocationProvider = IPLocationProviderFactory::getProvider(IPLocationProviders::IP2Location);

        // $locationInfo = $IpLocationProvider->getIpInfo($request->ip());

        $query = Listing::search($request->search)
            // ->options([
            //     'filter_by' => implode(' && ', $filters),
            // ]);
            ->when($request->propertyType, fn($query) => $query->where('propertyType', $request->propertyType))
            ->when($request->spaceType, fn($query) => $query->where('spaceType', $request->spaceType))
            ->when($request->minPrice, fn($query) => $query->where('price', ">={$request->minPrice}"))
            ->when($request->maxPrice, fn($query) => $query->where('price', "<={$request->maxPrice}"))
            ->when($request->rating, fn($query) => $query->where('rating', ">={$request->rating}"))
            ->when($request->city, fn($query) => $query->where('city', "={$request->city}"))
            ->when($request->state, fn($query) => $query->where('state', "={$request->state}"))
            ->when($request->country, fn($query) => $query->where('country', "={$request->country}"))
            ->when($request->facilities, fn($query) => $query->where('facilities', "=[{$request->facilities}]"))
            ->when($request->orderBy, fn($query) => $query->orderBy($request->orderBy, $request->sortOrder ?? 'asc'));
        // ->when(auth()->check(), fn ($query) => $query->withCount([
        //     'favouritedBy' => fn ($query) => $query->where('user_id', auth()->id())
        // ]));

        $pagedProperties = $query->paginate(
            page: $request->get('page', 1),
            perPage: $request->get('perPage', 20)
        );

        return $this->pageResults($pagedProperties, function (Listing $listing) {
            $listing->price = $listing->getPrice();
            $listing->images = $listing->media->map(function ($media) use ($listing) {
                return $this->getSignedUrl(
                    key: "property_image_{$listing->id}_{$media->id}",
                    filePath: $media->filepath,
                    durationInMins: 60
                );
            });
            return ListingResource::makeProperty($listing);
        });
    }

    public function fetchHostProperties(User $host, Request $request)
    {
        $query = Listing::where('host_id', $host->id)
            ->with(['media', 'settings'])
            ->when(auth()->check(), fn($query) => $query->withCount([
                'favouritedBy' => fn($query) => $query->where('user_id', auth()->id())
            ]));

        $pagedProperties = $query->paginate(
            page: $request->get('page', 1),
            perPage: $request->get('perPage', 10)
        );

        return $this->pageResults($pagedProperties, function (Listing $listing) {
            $listing->images = $listing->media->map(function ($media) use ($listing) {
                return $this->getSignedUrl(
                    key: "property_image_{$listing->id}_{$media->id}",
                    filePath: $media->filepath,
                    durationInMins: 60
                );
            });
            return ListingResource::makeProperty($listing);
        });
    }

    public function fetchProperty(Listing $listing)
    {
        $listing->load([
            'facilities:id,name,icon',
            'tags:id,name',
            'media',
            'host:id,first_name,last_name',
            'futureAvailability',
        ])
            ->when(auth()->check(), fn($query) => $query->withCount([
                'favouritedBy' => fn($query) => $query->where('user_id', auth()->id())
            ]));

        $listing->price = $listing->getPrice();
        $serviceChargePercent = config('app.service_charge');
        $serviceCharge = $listing->price * $serviceChargePercent;
        $listing->serviceCharge = $serviceCharge;

        $cautionDeposit = $listing->getCautionDeposit();
        $listing->cautionDeposit = $cautionDeposit;

        $listing->images = $listing->media->map(function ($media) use ($listing) {
            return [
                'id' => $media->id,
                'title' => $media->title,
                'description' => $media->description,
                'url' => $this->getSignedUrl(
                    key: "property_image_{$listing->id}_{$media->id}",
                    filePath: $media->filepath,
                    durationInMins: 60
                )
            ];
        });

        return ListingResource::makePropertyDetails($listing);
    }

    public function toggleFavourite(User $user, Listing $listing)
    {
        $user->favouriteListings()->toggle([$listing->id]);
        return ['message' => 'Favourite status updated'];
    }

    public function fetchFavourites(User $user, Request $request): array
    {
        $pagedFavourites = $user->favouriteListings()
            ->with('media')
            ->withCount([
                'favouritedBy' => fn($query) => $query->where('user_id', $user->id)
            ])
            ->paginate(
                page: $request->get('page', 1),
                perPage: $request->get('perPage', 10)
            );

        return $this->pageResults($pagedFavourites, function (Listing $listing) {
            $listing->price = $listing->getPrice();
            $listing->images = $listing->media->map(function ($media) use ($listing) {
                return $this->getSignedUrl(
                    key: "property_image_{$listing->id}_{$media->id}",
                    filePath: $media->filepath,
                    durationInMins: 60
                );
            });
            return ListingResource::makeProperty($listing);
        });
    }

    public function fetchCities(): array
    {
        return [
            'cities' => Listing::distinct('city')->orderBy('city', 'ASC')->pluck('city'),
        ];
    }
}
