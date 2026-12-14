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
use Illuminate\View\View;

class BranchCustomerController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $branchId = $user->branch_id;
        abort_if(!$branchId, 403, 'Akun Anda tidak terhubung dengan cabang manapun.');

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $agencyId = (string) $request->query('agency_id', '');
        $sort = (string) $request->query('sort', 'latest');

        $baseQuery = Customer::query()->where('branch_id', $branchId);

        $summary = [
            'total' => (clone $baseQuery)->count(),
            'complete' => (clone $baseQuery)->whereHas('qcRecord', fn($q) => $q->where('qc_status', 'complete'))->count(),
            'progress' => (clone $baseQuery)->whereHas('qcRecord', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('qc_status')->orWhere('qc_status', '!=', 'complete');
                })->whereNotNull('final_call_status')
                    ->where('final_call_status', '!=', 'belum_dihubungi');
            })->count(),
            'pending' => (clone $baseQuery)->where(function ($q) {
                $q->whereDoesntHave('qcRecord')
                    ->orWhereHas('qcRecord', function ($sub) {
                        $sub->where(function ($s) {
                            $s->whereNull('qc_status')->orWhere('qc_status', '!=', 'complete');
                        })->where(function ($s) {
                            $s->whereNull('final_call_status')->orWhere('final_call_status', 'belum_dihubungi');
                        });
                    });
            })->count(),
        ];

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

        if ($agencyId !== '' && ctype_digit($agencyId)) {
            $query->where('agency_id', (int) $agencyId);
        }

        if ($status === 'complete') {
            $query->whereHas('qcRecord', fn($q) => $q->where('qc_status', 'complete'));
        } elseif ($status === 'progress') {
            $query->whereHas('qcRecord', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('qc_status')->orWhere('qc_status', '!=', 'complete');
                })->whereNotNull('final_call_status')
                    ->where('final_call_status', '!=', 'belum_dihubungi');
            });
        } elseif ($status === 'pending') {
            $query->where(function ($q) {
                $q->whereDoesntHave('qcRecord')
                    ->orWhereHas('qcRecord', function ($sub) {
                        $sub->where(function ($s) {
                            $s->whereNull('qc_status')->orWhere('qc_status', '!=', 'complete');
                        })->where(function ($s) {
                            $s->whereNull('final_call_status')->orWhere('final_call_status', 'belum_dihubungi');
                        });
                    });
            });
        }

        if ($sort === 'oldest') {
            $query->oldest();
        } elseif ($sort === 'name_asc') {
            $query->orderBy('nama_pelanggan');
        } else {
            $query->latest();
        }

        $customers = $query->paginate(15)->withQueryString();

        $agencies = Agency::query()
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
        $validated = $request->validated();

        $customer = DB::transaction(function () use ($validated, $user) {
            $namaSf = null;
            if (!empty($validated['kode_sf'])) {
                $sale = Sale::where('kode_sf', $validated['kode_sf'])
                    ->where('branch_id', $user->branch_id)
                    ->first();
                $namaSf = $sale?->nama_sf;
            }

            $customer = Customer::create([
                ...$validated,
                'branch_id' => $user->branch_id,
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

    public function create(): View
    {
        $agencies = Agency::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('branch.customers.create', compact('agencies'));
    }

    public function show(Request $request, Customer $customer): View
    {
        $user = $request->user();
        abort_if(
            !$user->branch_id || (int) $customer->branch_id !== (int) $user->branch_id,
            403,
            'Anda tidak memiliki akses ke data pelanggan cabang lain.'
        );

        $customer->load(['branch:id,name', 'agency:id,name', 'qcRecord']);

        return view('branch.customers.show', compact('customer'));
    }
}
