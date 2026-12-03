<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Models\PostalCode;
use App\Support\NigerianLocations;
use Illuminate\Http\Request;

class PostalCodeController extends Controller
{
    /**
     * Look up postal codes by state, and optionally LGA / search term.
     *
     * GET /api/postal-codes?state=Lagos&lga=Ikeja&q=
     *
     * The frontend uses this to auto-fill the postal code once a user has
     * selected a state and LGA. Nigerian 6-digit codes are area-level, so a
     * single LGA can return several codes; the client picks one when needed.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'country' => 'sometimes|string|max:64',
            'state' => 'required|string|max:64',
            'lga' => 'sometimes|nullable|string|max:128',
            'q' => 'sometimes|nullable|string|max:128',
            'limit' => 'sometimes|integer|min:1|max:500',
        ]);

        $state = NigerianLocations::canonicalState($validated['state']);

        $query = PostalCode::query()
            ->where('country', $validated['country'] ?? 'Nigeria')
            ->where('state', $state);

        if (!empty($validated['lga'])) {
            $query->where(
                'lga',
                NigerianLocations::canonicalLga($validated['state'], $validated['lga'])
            );
        }

        if (!empty($validated['q'])) {
            $term = '%' . $validated['q'] . '%';

            $query->where(function ($builder) use ($term) {
                $builder->where('area', 'like', $term)
                    ->orWhere('ward', 'like', $term)
                    ->orWhere('postal_code', 'like', $term);
            });
        }

        $postalCodes = $query
            ->orderBy('lga')
            ->orderBy('area')
            ->orderBy('postal_code')
            ->limit($validated['limit'] ?? 500)
            ->get([
                'id',
                'country',
                'state',
                'lga',
                'area',
                'ward',
                'postal_code',
                'source',
                'confidence',
            ]);

        return ResponseHelper::withSuccess(
            'Postal codes retrieved successfully.',
            $postalCodes
        );
    }
}
