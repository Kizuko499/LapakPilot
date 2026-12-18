<?php
namespace App\Http\Controllers;
use App\Models\Review;
use Illuminate\Http\Request;
class UlasanController extends Controller {
    public function index() {
        $ulasan = Review::with('product')->whereHas('product', fn ($q) => $q->where('store_id', $this->tokoAktif()->id))
            ->latest()->get();
        return view('ulasan.index', ['title' => 'Ulasan Pembeli', 'ulasan' => $ulasan]);
    }
    public function balas(Request $request, Review $review) {
        abort_unless($review->product && $review->product->store_id === $this->tokoAktif()->id, 403);
        $data = $request->validate(['balasan' => 'required|string|max:500']);
        $review->update(['balasan_toko' => $data['balasan'], 'dibalas_pada' => now()]);
        return back()->with('sukses', 'Balasan toko terkirim dan tampil di bawah ulasan pembeli.');
    }
}
