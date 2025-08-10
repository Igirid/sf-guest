<?php

namespace App\Services;

use App\Models\User;
use App\Models\DamageReport;
use App\Models\Listing;
use Illuminate\Support\Facades\Auth;

use Illuminate\Auth\AuthenticationException;


class DamageReportService
{


    public function fetchDamages(Listing|null $listing, $page, $perPage)
    {
        $guest = $this->getGuest();
        return $guest->damages()
            ->when($listing, function ($query, $lst) {
                $query->where('listing_id', $lst->id);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(perPage: $perPage, page: $page);
    }
    protected function getGuest(): User|null
    {
        $guest = Auth::guard('api')->user();
        throw_if(!$guest, new AuthenticationException());
        return $guest;
    }

    public function reportDamage(array $data)
    {
        return DamageReport::updateOrCreate($data);
    }
}
