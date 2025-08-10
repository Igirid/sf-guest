<?php

namespace App\Services;

use App\Models\Listing;


class ListingService
{

    public function getListing(string $id)
    {
        return Listing::findOrFail($id);
    }

    
}
