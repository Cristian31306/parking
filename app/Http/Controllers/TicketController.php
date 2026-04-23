<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\Vehicle;
use App\Models\CashShift;
use App\Models\Membership;
use App\Services\BillingService;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Inertia\Inertia;

class TicketController extends Controller
{
    protected $billingService;

    public function __construct(BillingService $billingService)
    {
        $this->billingService = $billingService;
    }

    public function history(Request $request)
    {
        $query = Ticket::with(['vehicle', 'user', 'payment'])
            ->orderBy('id', 'desc');

        if ($request->has('plate')) {
            $query->whereHas('vehicle', function($q) use ($request) {
                $q->where('plate', 'like', "%{$request->plate}%");
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        return Inertia::render('Tickets/Index', [
            'tickets' => $query->paginate(20)->withQueryString(),
            'filters' => $request->only(['plate', 'status'])
        ]);
    }

    public function entry()
    {
        $categories = \App\Models\Rate::where('is_active', true)
            ->pluck('vehicle_type')
            ->unique()
            ->values();

        return Inertia::render('Tickets/Entry', [
            'categories' => $categories
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'plate'       => 'required|string|max:10',
            'type'        => 'required|string',
            'observation' => 'nullable|string',
            'stay_type'   => 'nullable|string|in:overnight,fullday',
        ]);

        $plate = strtoupper(trim($request->plate));

        // Verificar si ya hay un ticket activo para esta placa
        $activeTicket = Ticket::whereHas('vehicle', function($q) use ($plate) {
            $q->where('plate', $plate);
        })->where('status', 'active')->first();

        if ($activeTicket) {
            return back()->withErrors(['plate' => 'Este vehículo ya tiene un ticket activo.']);
        }

        $vehicle = Vehicle::firstOrCreate(
            ['plate' => $plate],
            ['type' => $request->type, 'observation' => $request->observation]
        );

        // Verificar si tiene membresía activa
        $activeMembership = Membership::where('vehicle_id', $vehicle->id)->active()->first();
        $stayType = $activeMembership ? 'membership' : ($request->stay_type ?? null);

        $ticket = Ticket::create([
            'vehicle_id' => $vehicle->id,
            'entry_time' => Carbon::now(),
            'status'     => 'active',
            'stay_type'  => $stayType,
            'user_id'    => auth()->id(),
        ]);

        return redirect()->route('tickets.entry')->with([
            'success'      => 'Vehículo registrado correctamente.',
            'print_ticket' => $ticket->load('vehicle', 'user'),
            'membership_info' => $activeMembership ? [
                'end_date' => $activeMembership->end_date instanceof \Carbon\Carbon ? $activeMembership->end_date->format('Y-m-d') : (string) $activeMembership->end_date,
                'days_left' => (int) Carbon::now()->diffInDays($activeMembership->end_date, false),
            ] : null,
        ]);
    }

    public function exit()
    {
        return Inertia::render('Tickets/Exit');
    }

    public function search(Request $request)
    {
        $plate = $request->query('plate');

        $query = Ticket::with('vehicle')->where('status', 'active');

        // Búsqueda por QR (ID de Ticket)
        if (str_starts_with($plate, 'TKT-')) {
            $ticketId = str_replace('TKT-', '', $plate);
            $query->where('id', $ticketId);
        } else {
            // Búsqueda tradicional por placa
            $query->whereHas('vehicle', function($q) use ($plate) {
                $q->where('plate', 'like', "%{$plate}%");
            });
        }

        $tickets = $query->get();

        $tickets->each(function($ticket) {
            $ticket->total = $this->billingService->calculateCurrentTotal($ticket);

            $diff = $ticket->entry_time->diff(now());
            $parts = [];
            if ($diff->d > 0) $parts[] = $diff->d . 'd';
            if ($diff->h > 0) $parts[] = $diff->h . 'h';
            if ($diff->i > 0) $parts[] = $diff->i . 'm';
            if (empty($parts)) $parts[] = '0m';

            $ticket->duration_text = implode(' ', $parts);

            // Verificar membresía activa para el badge en salida y avisos
            $activeMembership = Membership::where('vehicle_id', $ticket->vehicle_id)
                ->active()
                ->first();
            
            $ticket->membership_info = $activeMembership ? [
                'end_date' => $activeMembership->end_date instanceof \Carbon\Carbon ? $activeMembership->end_date->format('Y-m-d') : (string) $activeMembership->end_date,
                'days_left' => (int) Carbon::now()->diffInDays($activeMembership->end_date, false),
            ] : null;

            $ticket->has_active_membership = $activeMembership ? true : false;
        });

        return response()->json($tickets);
    }

    public function pay(Ticket $ticket, Request $request)
    {
        // Si el vehículo tiene membresía activa, cerrar a $0
        $hasMembership = $ticket->stay_type === 'membership'
            || Membership::where('vehicle_id', $ticket->vehicle_id)->active()->exists();

        if ($hasMembership) {
            $request->merge(['amount' => 0, 'method' => 'membership']);
        } else {
            $request->validate([
                'amount' => 'required|numeric|min:0',
                'method' => 'required|string', // Permissive string for now to avoid 'in' rule errors
            ]);
        }

        try {
            $this->billingService->processPayment($ticket, $request->amount, $request->input('method') ?? 'efectivo');
            return redirect()->route('tickets.exit')->with('success', 'Pago procesado y ticket cerrado.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function annul(Ticket $ticket)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Solo los administradores pueden anular tickets.');
        }

        if ($ticket->status === 'cancelled') {
            return back()->with('error', 'Este ticket ya ha sido anulado.');
        }

        $oldStatus = $ticket->status;
        $ticket->status = 'cancelled';
        $ticket->save();

        // Al anular, mantenemos el valor para ver cuánto se anuló, 
        // pero la lógica de reportes ignorará los tickets 'cancelled'.
        if ($ticket->payment) {
            // No hacemos nada al monto, el status del ticket 'cancelled' manda.
        }

        AuditLog::log('cancelled', "Se anuló el ticket #{$ticket->id} (Placa: {$ticket->vehicle->plate})", $ticket, [
            'old_status' => $oldStatus,
            'amount' => $ticket->payment?->amount ?? 0
        ]);

        return back()->with('success', 'El ticket ha sido anulado correctamente.');
    }
}
