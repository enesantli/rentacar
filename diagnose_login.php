diagnose_login.php
<?php
$pdo = new PDO("mysql:host=127.0.0.1;dbname=rentacars;charset=utf8mb4","root","",[
  PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
]);

function row($pdo,$sql,$p){ $st=$pdo->prepare($sql); $st->execute($p); return $st->fetch() ?: []; }

$a = row($pdo,"SELECT id,username,
        LENGTH(password) p_len, LEFT(password,7) p7,
        LENGTH(password_hash) ph_len, LEFT(password_hash,7) ph7,
        COALESCE(rol,'(null)') rol
      FROM admins WHERE username=? LIMIT 1", ['admin']);

$k = row($pdo,"SELECT id,email,
        LENGTH(sifre) s_len, LEFT(sifre,7) s7,
        LENGTH(password_hash) ph_len, LEFT(password_hash,7) ph7,
        COALESCE(rol,'(null)') rol
      FROM kullanicilar WHERE email=? LIMIT 1", ['admin@rentacars.local']);

echo "<pre>ADMINS(admin):\n"; print_r($a);
echo "\nKULLANICILAR(email=admin@rentacars.local):\n"; print_r($k);

// doğrulama testleri
function verify($hash,$plain){ return ($hash && password_verify($plain,$hash)) ? 'OK' : 'NO'; }
echo "\nTESTS (123456):\n";
if ($a) {
  echo "admins.password_hash vs 123456 => ".verify($a['ph7']?row($pdo,"SELECT password_hash FROM admins WHERE id=?",[$a['id']])['password_hash']:'','123456')."\n";
  echo "admins.password == 123456     => ".(($a['p_len']>0 && row($pdo,"SELECT password FROM admins WHERE id=?",[$a['id']])['password']==='123456')?'OK':'NO')."\n";
}
if ($k) {
  echo "kullanicilar.password_hash vs 123456 => ".verify($k['ph7']?row($pdo,"SELECT password_hash FROM kullanicilar WHERE id=?",[$k['id']])['password_hash']:'','123456')."\n";
  echo "kullanicilar.sifre == 123456         => ".(($k['s_len']>0 && row($pdo,"SELECT sifre FROM kullanicilar WHERE id=?",[$k['id']])['sifre']==='123456')?'OK':'NO')."\n";
}
