<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LibraryDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_can_be_created_updated_and_deleted(): void
    {
        $book = Book::create([
            'judul' => 'Dasar Pemrograman',
            'penulis' => 'Rina',
            'penerbit' => 'Penerbit Kampus',
            'tahun_terbit' => 2024,
            'stok' => 5,
        ]);

        $this->assertDatabaseHas('books', ['id' => $book->id, 'stok' => 5]);
        $book->update(['stok' => 3]);
        $this->assertSame(3, (int) $book->fresh()->stok);
        $book->delete();
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_loan_is_related_to_a_book_and_a_user(): void
    {
        $book = Book::create([
            'judul' => 'Algoritma',
            'penulis' => 'Dewi',
            'penerbit' => 'Penerbit Kampus',
            'tahun_terbit' => 2023,
            'stok' => 2,
        ]);
        $userId = DB::table('users')->insertGetId([
            'name' => 'Pengguna Uji',
            'email' => 'uji@example.test',
            'password' => 'fixture',
        ]);
        $loan = $book->loans()->create([
            'user_id' => $userId,
            'tanggal_pinjam' => '2026-12-19',
            'status' => 'Dipinjam',
        ]);

        $this->assertTrue($loan->book->is($book));
        $this->assertSame($userId, (int) $loan->user_id);
        $loan->update(['status' => 'Dikembalikan', 'tanggal_kembali' => '2026-12-20']);
        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'status' => 'Dikembalikan',
        ]);
    }
}
