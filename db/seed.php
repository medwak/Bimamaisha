<?php
require_once __DIR__ . '/../src/bootstrap.php';

db()->exec(file_get_contents(__DIR__ . '/schema.sql'));

// code, name, category, description, kind, base, min_premium, min_sum, max_sum, min_age, max_age, waiting, age, smoker, family
$products = [
 ['MAT','Maternity Cover','Birth & Childhood','Antenatal care, delivery and newborn care.','rate',8,6000,50000,300000,18,45,270,0,0,0],
 ['CHILD','Child Health','Birth & Childhood','Hospital and clinic cover for your child, bought by a parent.','flat',9000,0,200000,200000,18,60,30,0,0,1],
 ['EDU','Education Savings Plan','Birth & Childhood','Save monthly towards school and university fees.','savings',1000,0,0,0,18,60,0,0,0,0],
 ['STUD','Student Accident','Youth','Injuries at school, college or on the way.','flat',1200,0,100000,100000,18,30,0,0,0,0],
 ['INP','Inpatient Health','Health','Hospital admission, surgery and ICU.','rate',2.5,8000,200000,5000000,18,65,30,1,1,1],
 ['OUTP','Outpatient Health','Health','Clinic visits, lab tests and medicine.','rate',14,7000,50000,300000,18,65,30,1,0,1],
 ['DENT','Dental & Optical','Health','Dental treatment, eye tests and glasses.','rate',18,3000,20000,100000,18,70,90,0,0,1],
 ['CRIT','Critical Illness','Health','Lump sum on diagnosis of cancer, stroke, kidney failure and similar.','rate',1.2,3000,500000,10000000,18,60,90,1,1,0],
 ['TERM','Term Life','Life & Income','Pays your family if you die during the term.','rate',0.45,3000,500000,50000000,18,65,0,1,1,0],
 ['WHOLE','Whole Life','Life & Income','Lifelong life cover.','rate',1.8,12000,500000,20000000,18,60,0,1,1,0],
 ['PA','Personal Accident','Life & Income','Accidental death, disability and medical costs.','rate',0.3,1500,200000,10000000,18,70,0,0,0,0],
 ['INCOME','Income Protection','Life & Income','Replaces income if illness or injury stops you working.','rate',2,5000,200000,5000000,18,60,90,1,1,0],
 ['JOB','Loan & Job Loss Protection','Life & Income','Covers loan instalments after redundancy.','rate',2.2,2500,50000,3000000,18,60,90,0,0,0],
 ['TPO','Motor Third Party','Motor','The legal minimum: damage and injury to others.','flat',7500,0,3000000,3000000,18,80,0,0,0,0],
 ['COMP','Motor Comprehensive','Motor','Accident, theft, fire and third party.','rate',4,20000,500000,15000000,18,75,0,0,0,0],
 ['BODA','Boda Boda Cover','Motor','Third party and rider accident cover for motorcycles.','flat',4500,0,100000,100000,18,65,0,0,0,0],
 ['HOME','Home & Contents','Property','Fire, burglary and water damage.','rate',0.25,3000,200000,50000000,18,90,14,0,0,0],
 ['DEVICE','Phone & Laptop','Property','Theft and accidental damage.','rate',6,1000,10000,400000,18,90,14,0,0,0],
 ['TRAVEL','Travel','Travel','Medical emergencies, lost bags and cancellations abroad.','rate',0.08,1500,1000000,10000000,18,80,0,1,0,1],
 ['WIBA','Work Injury (WIBA)','Business','Injury cover for your employees.','rate',0.8,5000,500000,50000000,18,90,0,0,0,0],
 ['BIZ','Business Fire & Burglary','Business','Premises, stock and equipment.','rate',0.35,7500,500000,100000000,18,90,14,0,0,0],
 ['LIAB','Public & Professional Liability','Business','Legal claims made against you or your business.','rate',0.6,10000,1000000,50000000,18,90,0,0,0,0],
 ['CYBER','Cyber Risk','Business','Data breaches, fraud and system downtime.','rate',1.5,15000,500000,20000000,18,90,30,0,0,0],
 ['CROP','Crop Insurance','Farming','Drought, floods, pests and disease.','rate',7,2000,20000,5000000,18,90,21,0,0,0],
 ['LIVE','Livestock Insurance','Farming','Death of cattle, goats and poultry from disease or accident.','rate',4.5,2000,30000,5000000,18,90,21,0,0,0],
 ['PENSION','Personal Pension','Retirement & Old Age','Save monthly for retirement.','savings',500,0,0,0,18,70,0,0,0,0],
 ['ANNUITY','Annuity Savings','Retirement & Old Age','Build a fund to convert into a retirement income.','savings',5000,0,0,0,45,75,0,0,0,0],
 ['SENIOR','Senior Health','Retirement & Old Age','Health cover from age 60, including chronic care.','rate',6,25000,200000,3000000,60,85,60,1,1,0],
 ['LTC','Long Term Care','Retirement & Old Age','Home nursing and assisted living.','rate',2.4,12000,300000,5000000,40,75,180,1,1,0],
 ['FUNERAL','Last Expense','Retirement & Old Age','Quick payout for funeral costs.','rate',2,1200,50000,500000,18,85,90,1,0,1],
];
$cols = 'code,name,category,description,kind,base,min_premium,min_sum,max_sum,min_age,max_age,waiting_days,age_rated,smoker_rated,family_rated';
foreach ($products as $p) {
    q("INSERT INTO products ($cols) VALUES (" . implode(',', array_fill(0, 15, '?')) . ')', $p);
}

$password = getenv('ADMIN_PASSWORD') ?: bin2hex(random_bytes(6));
q("INSERT INTO users (full_name,email,phone,dob,password_hash,role) VALUES (?,?,?,?,?,'admin')",
  ['Administrator', 'admin@bimamaisha.test', '0700000000', '1990-01-01', password_hash($password, PASSWORD_DEFAULT)]);

echo count($products) . " products loaded.\nAdmin login: admin@bimamaisha.test / $password\n";
