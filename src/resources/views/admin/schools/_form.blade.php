<div class="panel">
    <h2>Informations de l'établissement</h2>

    <div class="form-grid">
        <div class="field">
            <label>Nom de l'établissement *</label>
            <input type="text" name="name" value="{{ old('name', $school->name ?? '') }}" required>
        </div>

        <div class="field">
            <label>Email</label>
            <input type="email" name="email" value="{{ old('email', $school->email ?? '') }}">
        </div>

        <div class="field">
            <label>Téléphone</label>
            <input type="text" name="phone" value="{{ old('phone', $school->phone ?? '') }}">
        </div>

        <div class="field">
            <label>Ville</label>
            <input type="text" name="city" value="{{ old('city', $school->city ?? '') }}">
        </div>

        <div class="field full">
            <label>Adresse</label>
            <input type="text" name="address" value="{{ old('address', $school->address ?? '') }}">
        </div>

        <div class="field">
            <label>Pays</label>
            <input type="text" name="country" value="{{ old('country', $school->country ?? 'Mali') }}">
        </div>

        <div class="field">
            <label>URL du logo (facultatif)</label>
            <input type="text" name="logo" value="{{ old('logo', $school->logo ?? '') }}" placeholder="https://...">
        </div>

        <div class="field">
            <label>Couleur principale</label>
            <input type="color" name="primary_color" value="{{ old('primary_color', $school->primary_color ?? '#2563eb') }}">
        </div>

        <div class="field">
            <label>Statut de l'établissement</label>
            <select name="status" required>
                <option value="pending" @selected(old('status', $school->status ?? 'pending') === 'pending')>En attente</option>
                <option value="active" @selected(old('status', $school->status ?? '') === 'active')>Actif</option>
                <option value="suspended" @selected(old('status', $school->status ?? '') === 'suspended')>Suspendu</option>
            </select>
        </div>
    </div>
</div>

<div class="panel">
    <h2>Abonnement</h2>

    <div class="form-grid">
        <div class="field">
            <label>Formule</label>
            @php($currentPlan = old('plan', $subscription->plan ?? 'starter'))
            <select name="plan" required>
                <option value="starter" @selected($currentPlan === 'starter')>Starter</option>
                <option value="standard" @selected($currentPlan === 'standard')>Standard</option>
                <option value="premium" @selected($currentPlan === 'premium')>Premium</option>
                <option value="enterprise" @selected($currentPlan === 'enterprise')>Enterprise</option>
            </select>
        </div>

        <div class="field">
            <label>Statut de l'abonnement</label>
            @php($currentSubscriptionStatus = old('subscription_status', $subscription->status ?? 'trial'))
            <select name="subscription_status" required>
                <option value="trial" @selected($currentSubscriptionStatus === 'trial')>Essai gratuit</option>
                <option value="active" @selected($currentSubscriptionStatus === 'active')>Actif</option>
                <option value="expired" @selected($currentSubscriptionStatus === 'expired')>Expiré</option>
                <option value="cancelled" @selected($currentSubscriptionStatus === 'cancelled')>Annulé</option>
            </select>
        </div>

        <div class="field">
            <label>Montant (FCFA)</label>
            <input type="number" name="amount" min="0" step="1" value="{{ old('amount', $subscription->amount ?? 0) }}">
        </div>

        <div class="field">
            <label>Facturation</label>
            @php($currentCycle = old('billing_cycle', $subscription->billing_cycle ?? 'monthly'))
            <select name="billing_cycle">
                <option value="monthly" @selected($currentCycle === 'monthly')>Mensuelle</option>
                <option value="yearly" @selected($currentCycle === 'yearly')>Annuelle</option>
            </select>
        </div>

        <div class="field">
            <label>Date de début</label>
            <input type="date" name="starts_at" value="{{ old('starts_at', isset($subscription) && $subscription->starts_at ? $subscription->starts_at->format('Y-m-d') : now()->format('Y-m-d')) }}">
        </div>

        <div class="field">
            <label>Date de fin</label>
            <input type="date" name="ends_at" value="{{ old('ends_at', isset($subscription) && $subscription->ends_at ? $subscription->ends_at->format('Y-m-d') : '') }}">
        </div>
    </div>
</div>

<div class="actions">
    <button class="btn" type="submit">{{ $buttonLabel }}</button>
    <a class="btn btn-secondary" href="{{ route('admin.schools.index') }}">Annuler</a>
</div>