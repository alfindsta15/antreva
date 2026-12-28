<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Service;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class CatalogController extends Controller
{
    public function providers(Request $request)
    {
        $p = Business::where('status', 'active')
            ->when($request->query('category'), fn ($q, $c) => $q->where('category', $c))
            ->when($request->query('q'), fn ($q, $s) => $q->whereRaw('lower(name) like ?', ['%'.addcslashes(mb_strtolower($s), '%_').'%']))
            ->orderBy('name')->paginate(min((int) $request->query('per_page', 15), 50));

        return ApiResponse::paginated($p, fn ($b) => $b->only(['id', 'name', 'slug', 'category', 'logo_path']));
    }

    public function branches(Request $request)
    {
        $p = Branch::where('status', 'active')
            ->when($request->query('business_id'), fn ($q, $id) => $q->where('business_id', $id))
            ->when($request->query('q'), fn ($q, $s) => $q->whereRaw('lower(name) like ?', ['%'.addcslashes(mb_strtolower($s), '%_').'%']))
            ->orderBy('name')->paginate(min((int) $request->query('per_page', 15), 50));

        return ApiResponse::paginated($p, fn ($b) => $b->only(['id', 'business_id', 'name', 'address', 'lat', 'lng', 'timezone', 'phone', 'operating_hours']));
    }

    public function services(Request $request)
    {
        $q = Service::where('is_active', true)
            ->when($request->query('business_id'), fn ($q, $id) => $q->where('business_id', $id))
            ->when($request->query('branch_id'), fn ($q, $id) => $q->whereHas('business.branches', fn ($b) => $b->whereKey($id))
                ->whereIn('id', fn ($sub) => $sub->select('service_id')->from('branch_service')->where('branch_id', $id)->where('is_active', true)));

        return ApiResponse::paginated($q->orderBy('name')->paginate(min((int) $request->query('per_page', 30), 100)),
            fn ($s) => $s->only(['id', 'business_id', 'name', 'category', 'prefix', 'duration_minutes', 'requires_appointment']));
    }
}
