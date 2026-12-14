<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\FaqResource;
use App\Models\Faq;
use Illuminate\Http\Request;

class FaqController extends Controller
{
    public function index(Request $request)
    {
        return FaqResource::collection($this->cari(Faq::urut(), $request->query('q'), ['pertanyaan', 'jawaban'])->get());
    }

    public function show(Faq $faq)
    {
        return new FaqResource($faq);
    }

    public function store(Request $request)
    {
        $faq = new Faq;
        $this->simpan($request, $faq);

        return (new FaqResource($faq))->response()->setStatusCode(201);
    }

    public function update(Request $request, Faq $faq)
    {
        $this->simpan($request, $faq);

        return new FaqResource($faq);
    }

    public function destroy(Faq $faq)
    {
        $faq->delete();

        return response()->noContent();
    }

    private function simpan(Request $request, Faq $faq): void
    {
        $wajib = $faq->exists ? 'sometimes' : 'required';
        $data = $request->validate([
            'pertanyaan' => "$wajib|string|max:500",
            'jawaban' => "$wajib|string",
            'kategori' => "$wajib|string|max:100",
            'urutan' => 'nullable|integer|min:0',
        ]);
        $faq->fill($data);
        $faq->urutan ??= (int) Faq::where('kategori', $faq->kategori)->max('urutan') + 1;
        $faq->save();
    }
}
