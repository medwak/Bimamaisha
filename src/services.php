<?php
declare(strict_types=1);

/** A rule the user broke; the message is safe to show them. */
class RuleError extends RuntimeException {}

function age_on(string $dob, string $on = 'today'): int {
    return (new DateTime($dob))->diff(new DateTime($on))->y;
}

function age_factor(int $age): float {
    return match (true) {
        $age < 30 => 1.0,
        $age < 40 => 1.2,
        $age < 50 => 1.5,
        $age < 60 => 2.0,
        $age < 70 => 2.8,
        default   => 3.8,
    };
}

function quote(array $p, int $age, float $sum, string $frequency, bool $smoker = false, int $dependants = 0): array {
    if ($age < $p['min_age'] || $age > $p['max_age']) {
        throw new RuleError("{$p['name']} is for ages {$p['min_age']} to {$p['max_age']}.");
    }
    if (!in_array($frequency, ['monthly', 'annual'], true)) {
        throw new RuleError('Choose monthly or annual payment.');
    }
    if ($p['kind'] === 'savings') {
        // For savings plans the "sum" is the monthly contribution.
        if ($sum < (float) $p['base'] || $sum > 1000000) {
            throw new RuleError('Contribution must be between KES ' . number_format((float) $p['base']) . ' and 1,000,000 a month.');
        }
        $instalment = round($frequency === 'monthly' ? $sum : $sum * 12, 2);
        return ['premium' => $instalment, 'sum' => 0.0, 'levies' => 0.0, 'stamp' => 0.0];
    }
    if ($sum < (float) $p['min_sum'] || $sum > (float) $p['max_sum']) {
        throw new RuleError('Cover amount must be between KES ' . number_format((float) $p['min_sum']) . ' and ' . number_format((float) $p['max_sum']) . '.');
    }
    if ($dependants < 0 || $dependants > 10) {
        throw new RuleError('Dependants must be between 0 and 10.');
    }
    $annual = $p['kind'] === 'rate' ? $sum * (float) $p['base'] / 100 : (float) $p['base'];
    if ($p['age_rated'])    $annual *= age_factor($age);
    if ($p['smoker_rated'] && $smoker) $annual *= 1.3;
    if ($p['family_rated']) $annual *= 1 + 0.35 * $dependants;
    $annual = max($annual, (float) $p['min_premium']);
    $premium = round($frequency === 'annual' ? $annual : $annual / 12 * config('monthly_loading'), 2);
    return [
        'premium' => $premium,
        'sum'     => $sum,
        'levies'  => round($premium * (config('training_levy') + config('pcf_levy')), 2),
        'stamp'   => (float) config('stamp_duty'),
    ];
}

function notify(int $userId, string $message): void {
    q('INSERT INTO notifications (user_id,message) VALUES (?,?) ON CONFLICT DO NOTHING', [$userId, $message]);
}

/** Records one instalment. Cover is only ever granted from today forward, never backdated. */
function pay_policy(int $policyId, int $userId, string $reference, ?string $today = null): void {
    $today ??= date('Y-m-d');
    $reference = strtoupper(trim($reference));
    if (!preg_match('/^[A-Z0-9]{8,15}$/', $reference)) {
        throw new RuleError('Enter the transaction code (8 to 15 letters and numbers).');
    }
    tx(function () use ($policyId, $userId, $reference, $today) {
        $pol = q('SELECT p.*, pr.kind, pr.name FROM policies p JOIN products pr ON pr.id=p.product_id
                  WHERE p.id=? AND p.user_id=? FOR UPDATE OF p', [$policyId, $userId])->fetch();
        if (!$pol || $pol['status'] === 'cancelled') throw new RuleError('That policy cannot be paid.');
        if (q('SELECT 1 FROM payments WHERE reference=?', [$reference])->fetch()) {
            throw new RuleError('That transaction code has already been used.');
        }
        $continuing = $pol['paid_until'] && $pol['paid_until'] >= $today;
        $from = $continuing ? date('Y-m-d', strtotime($pol['paid_until'] . ' +1 day')) : $today;
        $end  = date('Y-m-d', strtotime($from . ($pol['frequency'] === 'monthly' ? ' +1 month -1 day' : ' +1 year -1 day')));

        // New policy, or back after the grace period: waiting periods start again.
        $graceOver = !$pol['paid_until']
            || strtotime($today) > strtotime($pol['paid_until'] . ' +' . config('grace_days') . ' days');
        $start = $graceOver ? $today : $pol['start_date'];

        $first  = !q('SELECT 1 FROM payments WHERE policy_id=?', [$policyId])->fetch();
        $levies = 0.0;
        if ($pol['kind'] !== 'savings') {
            $levies = round((float) $pol['premium'] * (config('training_levy') + config('pcf_levy')), 2)
                    + ($first ? config('stamp_duty') : 0);
        }
        q('INSERT INTO payments (policy_id,amount,levies,reference,period_start,period_end) VALUES (?,?,?,?,?,?)',
          [$policyId, (float) $pol['premium'] + $levies, $levies, $reference, $from, $end]);
        q("UPDATE policies SET status='active', start_date=?, paid_until=? WHERE id=?", [$start, $end, $policyId]);
        notify($userId, "Payment $reference received. {$pol['name']} is paid up to $end.");
    });
}

/** Cover amount not yet used by approved or pending claims. */
function cover_left(int $policyId, float $sum, int $exceptClaim = 0): float {
    $used = q("SELECT COALESCE(SUM(COALESCE(approved, amount)),0) FROM claims
               WHERE policy_id=? AND status<>'rejected' AND id<>?", [$policyId, $exceptClaim])->fetchColumn();
    return max(0.0, $sum - (float) $used);
}

function file_claim(int $policyId, int $userId, string $date, string $description, float $amount, ?string $document = null): int {
    return tx(function () use ($policyId, $userId, $date, $description, $amount, $document) {
        $pol = q('SELECT p.*, pr.kind, pr.waiting_days FROM policies p JOIN products pr ON pr.id=p.product_id
                  WHERE p.id=? AND p.user_id=? FOR UPDATE OF p', [$policyId, $userId])->fetch();
        if (!$pol) throw new RuleError('Policy not found.');
        if ($pol['kind'] === 'savings') throw new RuleError('Savings plans do not take claims.');
        if ($pol['status'] === 'cancelled') throw new RuleError('This policy was cancelled.');
        $d = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date || $date > date('Y-m-d')) throw new RuleError('Enter a valid date that is not in the future.');
        if (!q('SELECT 1 FROM payments WHERE policy_id=? AND ? BETWEEN period_start AND period_end', [$policyId, $date])->fetch()) {
            throw new RuleError('The policy was not paid up on that date.');
        }
        $covered = date('Y-m-d', strtotime($pol['start_date'] . " +{$pol['waiting_days']} days"));
        if ($date < $covered) throw new RuleError("Waiting period: claims count for events from $covered.");
        if (trim($description) === '') throw new RuleError('Describe what happened.');
        if ($amount <= 0 || $amount > cover_left($policyId, (float) $pol['sum_insured'])) {
            throw new RuleError('Amount must be above zero and within the cover left on this policy.');
        }
        return (int) q('INSERT INTO claims (policy_id,incident_date,description,amount,document) VALUES (?,?,?,?,?) RETURNING id',
            [$policyId, $date, trim($description), $amount, $document])->fetchColumn();
    });
}

function decide_claim(int $claimId, string $action, float $approved, string $note): void {
    tx(function () use ($claimId, $action, $approved, $note) {
        $c = q('SELECT c.*, p.user_id, p.sum_insured FROM claims c JOIN policies p ON p.id=c.policy_id
                WHERE c.id=? FOR UPDATE', [$claimId])->fetch();
        if (!$c) throw new RuleError('Claim not found.');
        $allowed = ['submitted' => ['approved', 'rejected'], 'approved' => ['paid']];
        if (!in_array($action, $allowed[$c['status']] ?? [], true)) throw new RuleError('That step is not allowed for this claim.');
        if ($action === 'approved') {
            $max = min((float) $c['amount'], cover_left((int) $c['policy_id'], (float) $c['sum_insured'], $claimId));
            if ($approved <= 0 || $approved > $max) throw new RuleError('Approved amount must be between 0 and ' . number_format($max) . '.');
        }
        if ($action === 'rejected' && trim($note) === '') throw new RuleError('Give a reason for rejecting.');
        q('UPDATE claims SET status=?, approved=?, note=? WHERE id=?',
          [$action, $action === 'approved' ? $approved : $c['approved'], trim($note) ?: $c['note'], $claimId]);
        notify((int) $c['user_id'], "Claim #$claimId is now $action.");
    });
}

/** Daily job: lapse unpaid policies and send reminders. */
function run_renewals(?string $today = null): array {
    $today ??= date('Y-m-d');
    $lapsed = q("UPDATE policies SET status='lapsed' WHERE status='active' AND paid_until < ?::date - ?::int
                 RETURNING id, user_id", [$today, config('grace_days')])->fetchAll();
    foreach ($lapsed as $l) notify((int) $l['user_id'], "Policy #{$l['id']} has lapsed. Pay to restart it.");
    $due = q("SELECT id, user_id, paid_until FROM policies WHERE status='active' AND paid_until <= ?::date + 7", [$today])->fetchAll();
    foreach ($due as $d) notify((int) $d['user_id'], "Policy #{$d['id']}: premium due, paid up to {$d['paid_until']}.");
    return ['lapsed' => count($lapsed), 'reminded' => count($due)];
}

function recommend(int $age, int $dependants, array $has): array {
    $r = ['INP' => 'A hospital bill is the most common large shock.', 'PA' => 'Low cost cover for accidents.'];
    if ($age < 30)  $r['PENSION'] = 'Starting early gives your savings the longest time to grow.';
    if ($age >= 30) $r['CRIT'] = 'Serious illness risk rises with age.';
    if ($age >= 25) $r['PENSION'] ??= 'Build income for the years after work.';
    if ($dependants > 0) {
        $r['TERM'] = 'People depend on your income.';
        $r['EDU'] = 'Plan school fees ahead.';
        $r['FUNERAL'] = 'Spares your family a sudden cost.';
    }
    if (!empty($has['car']))      $r['COMP'] = 'You own a car.';
    if (!empty($has['bike']))     $r['BODA'] = 'You ride a motorcycle.';
    if (!empty($has['home']))     $r['HOME'] = 'Protect your house and belongings.';
    if (!empty($has['business'])) { $r['BIZ'] = 'Protect stock and premises.'; $r['WIBA'] = 'Needed if you employ people.'; }
    if (!empty($has['farm']))     { $r['CROP'] = 'Weather and pest risk.'; $r['LIVE'] = 'Protect your animals.'; }
    if (!empty($has['loan']))     $r['JOB'] = 'Keeps loan payments going if you lose your job.';
    if ($age >= 50) $r['LTC'] = 'Plan for care in later life.';
    if ($age >= 60) { $r['SENIOR'] = 'Health cover designed for your age.'; unset($r['INP'], $r['PENSION']); }
    return $r;
}

/** Projected fund at retirement, in future money and in today's money. */
function retirement(int $age, int $retireAt, float $monthly, float $saved, float $growth, float $inflation): array {
    $months = max(0, ($retireAt - $age) * 12);
    $r = (1 + $growth / 100) ** (1 / 12) - 1;
    $fund = $saved;
    for ($m = 0; $m < $months; $m++) $fund = $fund * (1 + $r) + $monthly;
    $real = $fund / (1 + $inflation / 100) ** ($months / 12);
    // Spread over 20 years in retirement, with the fund only keeping pace with inflation.
    return ['fund' => $fund, 'real' => $real, 'income' => $real / 240];
}

function statutory(float $gross): array {
    return [
        'shif' => $gross > 0 ? max(config('shif_min'), round($gross * config('shif_rate'), 2)) : 0,
        'nssf' => round(min(max($gross, 0), config('nssf_uel')) * config('nssf_rate'), 2),
    ];
}
