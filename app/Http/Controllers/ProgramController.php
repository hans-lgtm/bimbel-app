<?php

namespace App\Http\Controllers;

use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProgramController extends Controller
{
    public function index(): View
    {
        $programs = Program::withCount('courseClasses')
            ->orderBy('name')
            ->paginate(10);

        return view('programs.index', compact('programs'));
    }

    public function create(): View
    {
        return view('programs.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProgram($request);
        $validated['is_active'] = $request->boolean('is_active', true);

        Program::create($validated);

        return redirect()
            ->route('programs.index')
            ->with('success', 'Program kursus berhasil ditambahkan.');
    }

    public function edit(Program $program): View
    {
        return view('programs.edit', compact('program'));
    }

    public function update(Request $request, Program $program): RedirectResponse
    {
        $validated = $this->validateProgram($request, $program->id);
        $validated['is_active'] = $request->boolean('is_active');

        $program->update($validated);

        return redirect()
            ->route('programs.index')
            ->with('success', 'Data program kursus berhasil diperbarui.');
    }

    public function destroy(Program $program): RedirectResponse
    {
        $program->delete();

        return redirect()
            ->route('programs.index')
            ->with('success', 'Program kursus berhasil dihapus.');
    }

    private function validateProgram(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('programs', 'code')->ignore($ignoreId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'monthly_fee' => ['required', 'numeric', 'min:0'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:60'],
        ], [
            'code.required' => 'Kode program wajib diisi.',
            'code.unique' => 'Kode program sudah digunakan.',
            'name.required' => 'Nama program wajib diisi.',
            'monthly_fee.required' => 'Biaya SPP bulanan wajib diisi.',
            'monthly_fee.numeric' => 'Biaya SPP harus berupa angka.',
            'duration_months.required' => 'Durasi program wajib diisi.',
        ]);

        $validated['monthly_fee'] = (int) round((float) $validated['monthly_fee']);

        return $validated;
    }
}
