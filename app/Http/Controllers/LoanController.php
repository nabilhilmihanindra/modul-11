<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Models\Loan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    // GET /api/loans - daftar peminjaman milik pengguna yang login
    public function index(Request $request): JsonResponse
    {
        $loans = $request->user()
            ->loans()
            ->with(['book', 'user:id,name,email'])
            ->latest()
            ->get();

        return response()->json($loans);
    }

    // POST /api/loans - tambah peminjaman baru (user_id otomatis dari token)
    public function store(StoreLoanRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['status'] = $data['status'] ?? 'Dipinjam';

        $loan = $request->user()->loans()->create($data);
        $loan->load(['book', 'user:id,name,email']);

        return response()->json($loan, 201);
    }

    // GET /api/loans/{id} - detail satu peminjaman milik sendiri
    public function show(Request $request, int|string $id): JsonResponse
    {
        $loan = $this->findOwnedLoan($request, $id);
        $loan->load(['book', 'user:id,name,email']);

        return response()->json($loan);
    }

    // PATCH /api/loans/{id} - ubah peminjaman milik sendiri (403 jika bukan pemilik)
    public function update(UpdateLoanRequest $request, int|string $id): JsonResponse
    {
        $loan = $this->findOwnedLoan($request, $id);
        $loan->update($request->validated());
        $loan->load(['book', 'user:id,name,email']);

        return response()->json($loan);
    }

    // DELETE /api/loans/{id} - hapus peminjaman milik sendiri (403 jika bukan pemilik)
    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $loan = $this->findOwnedLoan($request, $id);
        $loan->delete();

        return response()->json(['message' => 'Data peminjaman berhasil dihapus']);
    }

    private function findOwnedLoan(Request $request, int|string $id): Loan
    {
        $loan = Loan::find($id);

        if (! $loan) {
            abort(404, 'Data peminjaman tidak ditemukan');
        }

        if ($loan->user_id != $request->user()->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses peminjaman ini');
        }

        return $loan;
    }
}
