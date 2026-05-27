<?php

namespace App\Http\Controllers\Admin;

use App\Models\Partner;
use App\Models\Booking;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AdminMaidController extends Controller
{
    /**
     * GET /api/admin/maids/verifications
     * List partners in verification queue with uploaded document details
     */
    public function verificationQueue(Request $request)
    {
        $query = Partner::query()
            ->where(function ($q) {
                $q->where('profile_submitted', true)
                    ->orWhereNotNull('id_proof_path')
                    ->orWhereNotNull('other_proof_path');
            });

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $status = $request->status;
            if ($status === 'verified') {
                $query->where('is_verified', true);
            } elseif ($status === 'pending') {
                $query->where('profile_submitted', true)->where('is_verified', false);
            } elseif ($status === 'incomplete') {
                $query->where('profile_submitted', false)->where('is_verified', false);
            }
        }

        $partners = $query
            ->orderByDesc('profile_submitted_at')
            ->orderByDesc('created_at')
            ->paginate(20, ['*'], 'page', (int) $request->query('page', 1));

        return response()->json([
            'success' => true,
            'data' => $partners->map(fn ($p) => [
                'partner_id' => $p->id,
                'name' => $p->name,
                'phone' => $p->phone,
                'profile_submitted' => (bool) $p->profile_submitted,
                'profile_submitted_at' => $p->profile_submitted_at?->format('Y-m-d H:i:s'),
                'verification_status' => $p->is_verified ? 'verified' : ((bool) $p->profile_submitted ? 'pending' : 'incomplete'),
                'documents' => [
                    'id_proof' => $this->formatDocumentPayload($p->id_proof_type, $p->id_proof_url, $p->id_proof_path),
                    'other_proof' => $this->formatDocumentPayload($p->other_proof_type, $p->other_proof_url, $p->other_proof_path),
                ],
            ]),
            'pagination' => [
                'total' => $partners->total(),
                'current_page' => $partners->currentPage(),
                'per_page' => $partners->perPage(),
                'last_page' => $partners->lastPage(),
            ],
        ], 200);
    }

    /**
     * GET /api/admin/maids/{maid_id}/verification
     * Get full verification details and uploaded docs for a single partner
     */
    public function verificationDetails($maid_id)
    {
        $maid = Partner::findOrFail($maid_id);

        return response()->json([
            'success' => true,
            'data' => [
                'partner_id' => $maid->id,
                'name' => $maid->name,
                'phone' => $maid->phone,
                'is_verified' => (bool) $maid->is_verified,
                'is_id_verified' => (bool) $maid->is_id_verified,
                'is_professional_complete' => (bool) $maid->is_professional_complete,
                'profile_submitted' => (bool) $maid->profile_submitted,
                'profile_submitted_at' => $maid->profile_submitted_at?->format('Y-m-d H:i:s'),
                'verification_status' => $maid->is_verified ? 'verified' : ((bool) $maid->profile_submitted ? 'pending' : 'incomplete'),
                'documents' => [
                    'id_proof' => $this->formatDocumentPayload($maid->id_proof_type, $maid->id_proof_url, $maid->id_proof_path),
                    'other_proof' => $this->formatDocumentPayload($maid->other_proof_type, $maid->other_proof_url, $maid->other_proof_path),
                ],
            ],
        ], 200);
    }

    /**
     * GET /api/admin/maids
     */
    public function index(Request $request)
    {
        $query = Partner::query();

        if ($request->has('search')) {
            $search = $request->search;
            $query->where('name', 'like', "%$search%")
                  ->orWhere('phone', 'like', "%$search%");
        }

        if ($request->has('status')) {
            $query->where('is_verified', $request->status === 'verified');
        }

        $sortBy = $request->query('sort_by', 'created_at');
        $query->orderByDesc($sortBy);

        $page = (int) $request->query('page', 1);
        $maids = $query->paginate(20, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $maids->map(fn($m) => [
                'id' => $m->id,
                'name' => $m->name,
                'phone' => $m->phone,
                'rating' => round($m->rating ?? 0, 1),
                'reviews_count' => $m->reviews_count ?? 0,
                'total_jobs' => $m->total_jobs ?? 0,
                'is_verified' => $m->is_verified,
                'status' => $m->is_active ? 'active' : 'inactive',
                'created_at' => $m->created_at?->format('Y-m-d H:i:s'),
            ]),
            'pagination' => [
                'total' => $maids->total(),
                'current_page' => $maids->currentPage(),
            ]
        ], 200);
    }

    /**
     * GET /api/admin/maids/{maid_id}
     */
    public function show($maid_id)
    {
        $maid = Partner::findOrFail($maid_id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $maid->id,
                'name' => $maid->name,
                'phone' => $maid->phone,
                'gender' => $maid->gender,
                'age' => $maid->age,
                'experience' => $maid->experience,
                'rating' => round($maid->rating ?? 0, 1),
                'reviews_count' => $maid->reviews_count ?? 0,
                'total_jobs' => $maid->total_jobs ?? 0,
                'photo_url' => $maid->photo_url,
                'is_verified' => $maid->is_verified,
                'is_professional_complete' => $maid->is_professional_complete,
                'status' => $maid->is_active ? 'active' : 'inactive',
                'created_at' => $maid->created_at?->format('Y-m-d H:i:s'),
            ]
        ], 200);
    }

    /**
     * GET /api/admin/maids/{maid_id}/bookings
     */
    public function bookings(Request $request, $maid_id)
    {
        $query = Booking::where('partner_id', $maid_id);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $bookings = $query->orderByDesc('created_at')
            ->paginate(20, ['*'], 'page', (int) $request->query('page', 1));

        return response()->json([
            'success' => true,
            'data' => $bookings->map(fn($b) => [
                'id' => $b->id,
                'customer_name' => $b->user?->name,
                'status' => $b->status,
                'total' => round($b->total, 2),
                'scheduled_date' => $b->scheduled_date?->format('Y-m-d'),
                'created_at' => $b->created_at?->format('Y-m-d H:i:s'),
            ]),
            'pagination' => [
                'total' => $bookings->total(),
                'current_page' => $bookings->currentPage(),
            ]
        ], 200);
    }

    /**
     * PUT /api/admin/maids/{maid_id}
     */
    public function update(Request $request, $maid_id)
    {
        $maid = Partner::findOrFail($maid_id);

        $validated = $request->validate([
            'status' => 'nullable|in:active,suspended',
            'skills' => 'nullable|array',
            'reason_for_suspension' => 'nullable|string',
        ]);

        if (isset($validated['status'])) {
            $maid->update([
                'is_active' => $validated['status'] === 'active',
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $maid->id,
                'status' => $maid->is_active ? 'active' : 'suspended',
            ]
        ], 200);
    }

    /**
     * GET /api/admin/maids/{maid_id}/earnings
     */
    public function earnings(Request $request, $maid_id)
    {
        $dateFrom = $request->input('date_from', now()->startOfMonth()->toDateString());
        $dateTo = $request->input('date_to', now()->toDateString());

        $earnings = Booking::where('partner_id', $maid_id)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->whereBetween('service_completed_at', [$dateFrom, $dateTo])
            ->sum('total');

        return response()->json([
            'success' => true,
            'data' => [
                'maid_id' => $maid_id,
                'period_from' => $dateFrom,
                'period_to' => $dateTo,
                'total_earnings' => round($earnings, 2),
                'currency' => '₹',
            ]
        ], 200);
    }

    /**
     * GET /api/admin/maids/earnings
     * List earnings for all partners with summary totals
     */
    public function earningsIndex(Request $request)
    {
        $dateFrom = $request->input('date_from', now()->startOfMonth()->toDateString());
        $dateTo = $request->input('date_to', now()->toDateString());
        $startAt = $dateFrom . ' 00:00:00';
        $endAt = $dateTo . ' 23:59:59';

        $query = Partner::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $query->withSum([
            'bookings as total_earnings' => function ($q) use ($startAt, $endAt) {
                $q->where('status', 'completed')
                    ->where('payment_status', 'paid')
                    ->whereBetween('service_completed_at', [$startAt, $endAt]);
            }
        ], 'total');

        $query->withCount([
            'bookings as total_completed_jobs' => function ($q) use ($startAt, $endAt) {
                $q->where('status', 'completed')
                    ->where('payment_status', 'paid')
                    ->whereBetween('service_completed_at', [$startAt, $endAt]);
            }
        ]);

        $query->withMax([
            'bookings as last_completed_at' => function ($q) use ($startAt, $endAt) {
                $q->where('status', 'completed')
                    ->where('payment_status', 'paid')
                    ->whereBetween('service_completed_at', [$startAt, $endAt]);
            }
        ], 'service_completed_at');

        $sortBy = $request->query('sort_by', 'total_earnings');
        $sortDir = $request->query('sort_dir', 'desc') === 'asc' ? 'asc' : 'desc';
        $allowedSort = ['name', 'created_at', 'total_earnings', 'total_completed_jobs', 'last_completed_at'];
        if (!in_array($sortBy, $allowedSort, true)) {
            $sortBy = 'total_earnings';
        }

        $query->orderBy($sortBy, $sortDir)->orderByDesc('id');

        $partners = $query->paginate(20, ['*'], 'page', (int) $request->query('page', 1));

        $summaryBase = Booking::query()
            ->whereNotNull('partner_id')
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->whereBetween('service_completed_at', [$startAt, $endAt]);

        return response()->json([
            'success' => true,
            'summary' => [
                'period_from' => $dateFrom,
                'period_to' => $dateTo,
                'partners_with_earnings' => (clone $summaryBase)->distinct('partner_id')->count('partner_id'),
                'total_completed_jobs' => (clone $summaryBase)->count(),
                'total_earnings' => round((clone $summaryBase)->sum('total'), 2),
                'currency' => '₹',
            ],
            'data' => $partners->map(fn ($p) => [
                'partner_id' => $p->id,
                'name' => $p->name,
                'phone' => $p->phone,
                'status' => $p->is_active ? 'active' : 'inactive',
                'is_verified' => (bool) $p->is_verified,
                'total_completed_jobs' => (int) ($p->total_completed_jobs ?? 0),
                'total_earnings' => round((float) ($p->total_earnings ?? 0), 2),
                'last_completed_at' => $p->last_completed_at,
            ]),
            'pagination' => [
                'total' => $partners->total(),
                'current_page' => $partners->currentPage(),
                'per_page' => $partners->perPage(),
                'last_page' => $partners->lastPage(),
            ],
        ], 200);
    }

    /**
     * PUT /api/admin/maids/{maid_id}/verify-documents
     */
    public function verifyDocuments(Request $request, $maid_id)
    {
        $maid = Partner::findOrFail($maid_id);

        // Normalize form-data values like "true"/"false" so multipart and JSON both work.
        $request->merge([
            'verified' => $this->normalizeBooleanInput($request->input('verified')),
        ]);

        $validated = $request->validate([
            'document_type' => 'required|in:aadhar,passport,voter_id,utility_bill,bank_statement,all',
            'verified' => 'required|boolean',
            'notes' => 'nullable|string',
        ]);

        if (!$maid->id_proof_path && !$maid->other_proof_path) {
            return response()->json([
                'success' => false,
                'message' => 'No documents uploaded by this partner yet.',
            ], 422);
        }

        $maid->update([
            'is_id_verified' => $validated['verified'],
            'is_verified' => $validated['verified'],
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $maid->id,
                'document_type' => $validated['document_type'],
                'is_verified' => $maid->is_verified,
                'is_id_verified' => $maid->is_id_verified,
            ]
        ], 200);
    }

    private function formatDocumentPayload(?string $type, ?string $urlValue, ?string $pathValue): array
    {
        $resolvedUrl = $this->normalizeDocumentUrl($urlValue, $pathValue);

        return [
            'type' => $type,
            'url' => $resolvedUrl,
            'image_url' => $resolvedUrl,
            'image' => $resolvedUrl,
            'uploaded' => !empty($pathValue),
        ];
    }

    private function normalizeDocumentUrl(?string $urlValue, ?string $pathValue): ?string
    {
        if (!empty($urlValue)) {
            if (str_starts_with($urlValue, 'http://') || str_starts_with($urlValue, 'https://')) {
                $parsedPath = parse_url($urlValue, PHP_URL_PATH);
                if (is_string($parsedPath) && str_starts_with($parsedPath, '/storage/')) {
                    return url(ltrim($parsedPath, '/'));
                }

                return $urlValue;
            }

            return url(ltrim($urlValue, '/'));
        }

        if (!empty($pathValue)) {
            return url('public/storage/' . ltrim($pathValue, '/'));
        }

        return null;
    }

    private function normalizeBooleanInput($value)
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value === 1;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
                return true;
            }

            if (in_array($normalized, ['0', 'false', 'no', 'off'], true)) {
                return false;
            }
        }

        return $value;
    }
}
