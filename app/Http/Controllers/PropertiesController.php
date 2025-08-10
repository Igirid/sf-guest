<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchPropertiesRequest;
use App\Models\Listing;
use App\Models\User;
use App\Services\PropertyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PropertiesController extends Controller
{

    public function __construct(private readonly PropertyService $propertyService)
    {

    }

    public function index( Request $request)
    {
        return $this->propertyService->fetchProperties($request);
    }

    public function search(SearchPropertiesRequest $request)
    {
        try {
            return $this->propertyService->searchProperties($request);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'An error occurred while searching properties.',
                'message' => $e->getMessage(),
                'request' => $request->all(),
            ], 500);
        }
    }

    public function hostProperties(User $host, Request $request)
    {
        return $this->propertyService->fetchHostProperties($host, $request);
    }

    public function show(Listing $listing)
    {
        return $this->propertyService->fetchProperty($listing);
    }

    public function toggleFavourite(Listing $listing)
    {
        $this->propertyService->toggleFavourite(Auth::user(), $listing);
        return response()->json(['message' => 'Favourite status updated']);
    }

    public function fetchFavourites(Request $request)
    {
        return $this->propertyService->fetchFavourites(Auth::user(), $request);
    }

    public function fetchCities()
    {
        return $this->propertyService->fetchCities();
    }
}
