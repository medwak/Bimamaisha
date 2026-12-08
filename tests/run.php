<?php
// WARNING: wipes the database it points at. Use a throwaway one.
require_once __DIR__ . '/../src/bootstrap.php';
if (!str_contains(config('db_dsn'), 'test')) exit("Refusing to run: DB_DSN must name a test database.\n");
ob_start(); require __DIR__ . '/../db/seed.php'; ob_end_clean();

$pass = $fail = 0;
function ok(bool $cond, string $name): void {
    global $pass, $fail;
    if ($cond) $pass++; else { $fail++; echo "FAIL: $name\n"; }
}
function refused(callable $fn, string $name): void {
    try { $fn(); ok(false, $name); } catch (RuleError) { ok(true, $name); }
}
$prod = fn(string $c) => q('SELECT * FROM products WHERE code=?', [$c])->fetch();
$day = fn(string $s) => date('Y-m-d', strtotime($s));

ok(quote($prod('TERM'), 25, 1000000, 'annual')['premium'] === 4500.0, 'term price');
ok(quote($prod('TERM'), 45, 1000000, 'annual', true)['premium'] === 8775.0, 'age and smoker loading');
refused(fn() => quote($prod('SENIOR'), 30, 500000, 'annual'), 'age limit');
refused(fn() => quote($prod('TERM'), 30, 10, 'annual'), 'sum limit');

$uid = (int) q("INSERT INTO users (full_name,email,phone,dob,password_hash) VALUES ('T','t@x.test','0712345678','1995-01-01','x') RETURNING id")->fetchColumn();
$mk = function (string $code, float $sum) use ($uid, $prod) {
    return (int) q("INSERT INTO policies (user_id,product_id,sum_insured,premium,frequency) VALUES (?,?,?,1000,'monthly') RETURNING id",
        [$uid, $prod($code)['id'], $sum])->fetchColumn();
};
$pa = $mk('PA', 200000);
refused(fn() => file_claim($pa, $uid, $day('today'), 'x', 100), 'no claim before paying');
pay_policy($pa, $uid, 'ABC1234567');
refused(fn() => pay_policy($pa, $uid, 'abc1234567'), 'code reuse');
refused(fn() => pay_policy($pa, $uid + 99, 'ZZZ1234567'), 'other user cannot pay/see');
refused(fn() => file_claim($pa, $uid, $day('-1 day'), 'x', 100), 'no backdated cover');
refused(fn() => file_claim($pa, $uid, $day('+1 day'), 'x', 100), 'no future event');
refused(fn() => file_claim($pa, $uid, $day('today'), 'x', 200001), 'over cover');
$c = file_claim($pa, $uid, $day('today'), 'Fell', 150000);
refused(fn() => file_claim($pa, $uid, $day('today'), 'Again', 60000), 'pending claims use up cover');
refused(fn() => decide_claim($c, 'paid', 0, ''), 'cannot pay before approval');
refused(fn() => decide_claim($c, 'approved', 160000, ''), 'cannot approve above asked');
decide_claim($c, 'approved', 100000, '');
ok(cover_left($pa, 200000) === 100000.0, 'cover left after approval');
decide_claim($c, 'paid', 0, '');
refused(fn() => decide_claim($c, 'paid', 0, ''), 'cannot pay twice');

$inp = $mk('INP', 500000);
pay_policy($inp, $uid, 'INP1234567');
refused(fn() => file_claim($inp, $uid, $day('today'), 'x', 100), 'waiting period');
ok((float) q('SELECT levies FROM payments WHERE policy_id=?', [$inp])->fetchColumn() === 44.5, 'levies plus stamp duty');

ok(run_renewals($day('+90 days'))['lapsed'] === 2, 'unpaid policies lapse');
pay_policy($pa, $uid, 'BACK123456', $day('+90 days'));
ok(q('SELECT start_date FROM policies WHERE id=?', [$pa])->fetchColumn() === $day('+90 days'), 'restart after lapse');

ok(statutory(5000) === ['shif' => 300, 'nssf' => 300.0], 'statutory minimum');
ok(statutory(200000)['nssf'] === 6480.0, 'nssf cap');
ok(isset(recommend(65, 0, [])['SENIOR']), 'senior advice');
ok(retirement(30, 31, 1000, 0, 0, 0)['fund'] === 12000.0, 'retirement maths');

echo "$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
