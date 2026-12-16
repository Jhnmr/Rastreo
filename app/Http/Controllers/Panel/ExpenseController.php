<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\CourierExpense;
use App\Services\EarningsService;
use App\Services\ImageUploader;
use App\Support\ActivityLogger;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Gastos: el transportista los registra desde el celular con foto del comprobante
 * y el administrador los aprueba (se suman a su próximo pago) o los rechaza.
 */
class ExpenseController extends Controller
{
    /** Los gastos del transportista que entra. */
    public function mine(Request $request, EarningsService $earnings): View
    {
        return view('panel.expenses.mine', [
            'expenses' => $request->user()->expenses()->latest('day')->latest('id')->limit(60)->get(),
            'currency' => $earnings->currency(),
        ]);
    }

    public function store(Request $request, EarningsService $earnings, ImageUploader $images, Settings $settings, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'day' => ['required', 'date', 'before_or_equal:'.$settings->today()->toDateString(), 'after:'.$settings->today()->subDays(60)->toDateString()],
            'category' => ['required', Rule::in(array_keys(CourierExpense::CATEGORIES))],
            'amount' => ['required', 'numeric', 'min:1', 'max:9999999'],
            'description' => ['nullable', 'string', 'max:255', 'required_if:category,other'],
            'receipt' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:12288'],
        ]);

        $expense = $request->user()->expenses()->create([
            'day' => $data['day'],
            'category' => $data['category'],
            'amount' => round((float) $data['amount'], 2),
            'currency' => $earnings->currency(),
            'description' => $data['description'] ?? null,
            'receipt_path' => $images->store($request->file('receipt'), CourierExpense::FOLDER, 1600, CourierExpense::DISK),
        ]);
        $logger->log('expense.created', "Gasto de {$request->user()->name}: {$expense->categoryLabel()} {$expense->currency} {$expense->amount}", $expense);

        return to_route('panel.expenses.mine')->with('status', __('Gasto enviado. Te avisamos cuando lo revisen.'));
    }

    /** Revisión (administradores). */
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('estado'), CourierExpense::STATUSES) ? $request->query('estado') : 'pending';

        return view('panel.expenses.index', [
            'status' => $status,
            'expenses' => CourierExpense::query()->with(['user:id,name', 'reviewer:id,name'])->where('status', $status)
                ->latest('day')->latest('id')->paginate(30)->withQueryString(),
            'pending' => CourierExpense::query()->where('status', 'pending')->count(),
        ]);
    }

    public function review(Request $request, CourierExpense $expense, EarningsService $earnings, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'review_note' => ['nullable', 'string', 'max:255', 'required_if:decision,reject'],
        ]);
        $earnings->review($expense, $data['decision'] === 'approve', $data['review_note'] ?? null, $request->user());
        $logger->log('expense.reviewed', "Gasto #{$expense->id} de {$expense->user->name}: {$data['decision']}", $expense);

        return back()->with('status', $data['decision'] === 'approve' ? __('Gasto aprobado: se suma a su próximo pago.') : __('Gasto rechazado.'));
    }

    /** Foto del comprobante: el dueño del gasto o un administrador. */
    public function receipt(Request $request, CourierExpense $expense): StreamedResponse
    {
        abort_unless($request->user()->isAdmin() || $expense->user_id === $request->user()->id, 404);
        abort_unless($expense->receipt_path && Storage::disk(CourierExpense::DISK)->exists($expense->receipt_path), 404);

        return Storage::disk(CourierExpense::DISK)->response($expense->receipt_path, headers: ['Cache-Control' => 'private, max-age=3600']);
    }
}
