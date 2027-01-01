<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SchoolController extends Controller
{
    public function index(Request $request)
    {
        $schools = School::query()
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('city', 'like', "%{$search}%");
                });
            })
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->with('subscriptions')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.schools.index', compact('schools'));
    }

    public function create()
    {
        return view('admin.schools.create');
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        DB::transaction(function () use ($data) {
            $school = School::create([
                'name' => $data['name'],
                'slug' => $this->uniqueSlug($data['name']),
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'country' => $data['country'] ?? 'Mali',
                'logo' => $data['logo'] ?? null,
                'primary_color' => $data['primary_color'] ?? '#2563eb',
                'status' => $data['status'],
            ]);

            $school->subscriptions()->create([
                'plan' => $data['plan'],
                'status' => $data['subscription_status'],
                'amount' => $data['amount'] ?? 0,
                'currency' => 'XOF',
                'billing_cycle' => $data['billing_cycle'],
                'starts_at' => $data['starts_at'] ?? now()->toDateString(),
                'ends_at' => $data['ends_at'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.schools.index')
            ->with('success', 'Établissement créé avec succès.');
    }

    public function show(School $school)
    {
        $school->load(['subscriptions', 'domains', 'users']);

        return view('admin.schools.show', compact('school'));
    }

    public function edit(School $school)
    {
        $school->load('subscriptions');
        $subscription = $school->subscriptions()->latest()->first();

        return view('admin.schools.edit', compact('school', 'subscription'));
    }

    public function update(Request $request, School $school)
    {
        $data = $this->validatedData($request, $school);

        DB::transaction(function () use ($data, $school) {
            $school->update([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'country' => $data['country'] ?? 'Mali',
                'logo' => $data['logo'] ?? null,
                'primary_color' => $data['primary_color'] ?? '#2563eb',
                'status' => $data['status'],
            ]);

            $subscription = $school->subscriptions()->latest()->first();

            if ($subscription) {
                $subscription->update([
                    'plan' => $data['plan'],
                    'status' => $data['subscription_status'],
                    'amount' => $data['amount'] ?? 0,
                    'currency' => 'XOF',
                    'billing_cycle' => $data['billing_cycle'],
                    'starts_at' => $data['starts_at'] ?? null,
                    'ends_at' => $data['ends_at'] ?? null,
                ]);
            } else {
                $school->subscriptions()->create([
                    'plan' => $data['plan'],
                    'status' => $data['subscription_status'],
                    'amount' => $data['amount'] ?? 0,
                    'currency' => 'XOF',
                    'billing_cycle' => $data['billing_cycle'],
                    'starts_at' => $data['starts_at'] ?? now()->toDateString(),
                    'ends_at' => $data['ends_at'] ?? null,
                ]);
            }
        });

        return redirect()
            ->route('admin.schools.show', $school)
            ->with('success', 'Établissement mis à jour avec succès.');
    }

    public function toggleStatus(School $school)
    {
        $school->update([
            'status' => $school->status === 'active' ? 'suspended' : 'active',
        ]);

        return back()->with('success', 'Statut de l’établissement mis à jour.');
    }

    private function validatedData(Request $request, ?School $school = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'logo' => ['nullable', 'string', 'max:2048'],
            'primary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'status' => ['required', Rule::in(['pending', 'active', 'suspended'])],
            'plan' => ['required', Rule::in(['starter', 'standard', 'premium', 'enterprise'])],
            'subscription_status' => ['required', Rule::in(['trial', 'active', 'expired', 'cancelled'])],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'billing_cycle' => ['required', Rule::in(['monthly', 'yearly'])],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'etablissement';
        $slug = $base;
        $counter = 1;

        while (School::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }
}