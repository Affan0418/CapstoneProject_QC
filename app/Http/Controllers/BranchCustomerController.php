<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Models\Agency;
use App\Models\Customer;
use App\Models\Sale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class BranchCustomerController extends Controller
{
    private const COMPLETE_STATUSES = ['complete', 'Sudah QC', 'sudah_qc'];

    public function index(Request $request): View
    {
        $user = $request->user();
        $branchId = $user->branch_id;
        abort_if(!$branchId, 403, 'Akun Anda tidak terhubung dengan cabang manapun.');

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $agencyId = trim((string) $request->query('agency_id', ''));
        $sort = (string) $request->query('sort', 'latest');

        $baseQuery = Customer::query()->where('branch_id', $branchId);

        $summary = [
            'total' => (clone $baseQuery)->count(),
            'complete' => $this->applyStatusFilter(clone $baseQuery, 'complete')->count(),
            'progress' => $this->applyStatusFilter(clone $baseQuery, 'progress')->count(),
            'pending' => $this->applyStatusFilter(clone $baseQuery, 'pending')->count(),
        ];

        $allowedAgencyIds = self::allowedAgencyIdsForBranch((int) $branchId);

        $query = Customer::query()
            ->with(['agency:id,name', 'qcRecord:id,customer_id,qc_status,final_call_status,tanggal_qc'])
            ->where('branch_id', $branchId);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('service_id', 'like', "%{$search}%")
                    ->orWhere('order_id', 'like', "%{$search}%")
                    ->orWhere('no_hp_utama', 'like', "%{$search}%")
                    ->orWhere('kode_sf', 'like', "%{$search}%")
                    ->orWhere('nama_sf', 'like', "%{$search}%");
            });
        }

        if ($agencyId !== '') {
            if (ctype_digit($agencyId) && in_array((int) $agencyId, $allowedAgencyIds, true)) {
                $query->where('agency_id', (int) $agencyId);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $this->applyStatusFilter($query, $status);

        if ($sort === 'oldest') {
            $query->oldest();
        } elseif ($sort === 'name_asc') {
            $query->orderBy('nama_pelanggan');
        } else {
            $query->latest();
        }

        $customers = $query->paginate(15)->withQueryString();

        $agencies = empty($allowedAgencyIds)
            ? collect()
            : Agency::query()
                ->whereIn('id', $allowedAgencyIds)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']);

        $branchName = $user->branch?->name ?? 'Branch';

        return view('branch.customers.index', compact(
            'customers',
            'agencies',
            'summary',
            'branchName',
            'search',
            'status',
            'agencyId',
            'sort'
        ));
    }

    public function store(StoreCustomerRequest $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $branchId = (int) $user->branch_id;
        abort_if(!$branchId, 403, 'Akun Anda tidak terhubung dengan cabang manapun.');

        $validated = $request->validated();

        if (!empty($validated['agency_id'])) {
            $allowedAgencyIds = self::allowedAgencyIdsForBranch($branchId);
            if (!in_array((int) $validated['agency_id'], $allowedAgencyIds, true)) {
                $msg = 'Agency yang dipilih tidak terdaftar pada cabang Anda.';
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => $msg,
                        'errors' => ['agency_id' => [$msg]],
                    ], 422);
                }

                return back()
                    ->withErrors(['agency_id' => $msg])
                    ->withInput();
            }
        }

        $customer = DB::transaction(function () use ($validated, $user, $branchId) {
            $namaSf = null;
            if (!empty($validated['kode_sf'])) {
                $sale = Sale::where('kode_sf', $validated['kode_sf'])
                    ->where('branch_id', $branchId)
                    ->first();
                $namaSf = $sale?->nama_sf;
            }

            $customer = Customer::create([
                ...$validated,
                'branch_id' => $branchId,
                'nama_sf' => $namaSf,
                'harga_paket' => $validated['harga_paket'] ?? 0,
                'biaya_pasang' => $validated['biaya_pasang'] ?? 0,
                'created_by' => $user->name,
                'updated_by' => $user->name,
            ]);

            $customer->qcRecord()->create([
                'final_call_status' => 'belum_dihubungi',
                'qc_status' => 'in_progress',
                'created_by' => $user->name,
                'updated_by' => $user->name,
            ]);

            return $customer->load(['branch', 'agency', 'qcRecord']);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data pelanggan berhasil ditambahkan.',
                'data' => $customer,
            ], 201);
        }

        return redirect()
            ->route('branch.customers.index')
            ->with('success', 'Data pelanggan berhasil ditambahkan.');
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $branchId = $user->branch_id;
        abort_if(!$branchId, 403, 'Akun Anda tidak terhubung dengan cabang manapun.');

        $allowedAgencyIds = self::allowedAgencyIdsForBranch((int) $branchId);
        $agencies = empty($allowedAgencyIds)
            ? collect()
            : Agency::query()
                ->whereIn('id', $allowedAgencyIds)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']);

        $salesQuery = Sale::query()
            ->where('branch_id', $branchId)
            ->orderBy('nama_sf');

        if (Schema::hasTable('sales') && Schema::hasColumn('sales', 'is_active')) {
            $salesQuery->where('is_active', true);
        }

        $sales = $salesQuery->get(['kode_sf', 'nama_sf']);
        $branchName = $user->branch?->name ?? 'Branch';

        return view('branch.customers.create', compact('agencies', 'sales', 'branchName'));
    }

    public function show(Request $request, Customer $customer): View
    {
        $user = $request->user();
        abort_if(
            !$user->branch_id || (int) $customer->branch_id !== (int) $user->branch_id,
            403,
            'Anda tidak memiliki akses ke data pelanggan cabang lain.'
        );

        $customer->load([
            'branch:id,name',
            'agency:id,name',
            'qcRecord.qcByUser:id,name',
            'qcRecord.calls',
        ]);

        return view('branch.customers.show', compact('customer'));
    }

    /**
     * Filter status QC yang seragam untuk ringkasan kartu KPI & tabel daftar pelanggan.
     */
    private function applyStatusFilter($query, string $status)
    {
        if ($status === 'complete') {
            return $query->whereHas(
                'qcRecord',
                fn ($q) => $q->whereIn('qc_status', self::COMPLETE_STATUSES)
            );
        }

        if ($status === 'progress') {
            return $query->whereHas('qcRecord', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('qc_status')
                        ->orWhereNotIn('qc_status', self::COMPLETE_STATUSES);
                })
                ->whereNotNull('final_call_status')
                ->whereRaw("LOWER(TRIM(final_call_status)) NOT IN ('', 'belum_dihubungi')");
            });
        }

        if ($status === 'pending') {
            return $query->where(function ($q) {
                $q->whereDoesntHave('qcRecord')
                    ->orWhereHas('qcRecord', function ($sub) {
                        $sub->where(function ($s) {
                            $s->whereNull('qc_status')
                                ->orWhereNotIn('qc_status', self::COMPLETE_STATUSES);
                        })->where(function ($s) {
                            $s->whereNull('final_call_status')
                                ->orWhereRaw("LOWER(TRIM(final_call_status)) IN ('', 'belum_dihubungi')");
                        });
                    });
            });
        }

        return $query;
    }

    /**
     * Ambil daftar ID agency aktif yang khusus dimiliki cabang tertentu (1 agency = 1 branch).
     */
    public static function allowedAgencyIdsForBranch(int $branchId): array
    {
        if (! Schema::hasTable('agencies')) {
            return [];
        }

        if (Schema::hasColumn('agencies', 'branch_id')) {
            return DB::table('agencies')
                ->where('is_active', true)
                ->where('branch_id', $branchId)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        // Fallback sementara hanya sebelum migrasi kolom branch_id dijalankan
        $activeAgencyIds = DB::table('agencies')
            ->where('is_active', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($activeAgencyIds)) {
            return [];
        }

        return self::resolveAgencyIdsFromRelations($branchId, $activeAgencyIds);
    }

    private static function resolveAgencyIdsFromRelations(int $branchId, array $candidateAgencyIds): array
    {
        $matched = [];

        if (
            Schema::hasTable('users')
            && Schema::hasColumn('users', 'agency_id')
            && Schema::hasColumn('users', 'branch_id')
        ) {
            $userQuery = DB::table('users')
                ->where('branch_id', $branchId)
                ->whereIn('agency_id', $candidateAgencyIds);

            if (Schema::hasColumn('users', 'role')) {
                $userQuery->where('role', 'agency');
            }

            $userAgencyIds = $userQuery
                ->distinct()
                ->pluck('agency_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $matched = array_merge($matched, $userAgencyIds);
        }

        if (
            Schema::hasTable('customers')
            && Schema::hasColumn('customers', 'agency_id')
            && Schema::hasColumn('customers', 'branch_id')
        ) {
            $customerAgencyIds = DB::table('customers')
                ->where('branch_id', $branchId)
                ->whereIn('agency_id', $candidateAgencyIds)
                ->distinct()
                ->pluck('agency_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $matched = array_merge($matched, $customerAgencyIds);
        }

        return array_values(array_unique($matched));
    }
}