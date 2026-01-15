<?php
function normalize_thai_name(string $s): string {
    $s = trim($s);
    $s = preg_replace('/\s+/u', ' ', $s);
    return $s;
}

function split_title_first_last(string $fullName): array {
    $fullName = normalize_thai_name($fullName);
    $result = ['title'=>'','first'=>'','last'=>''];
    if ($fullName === '') return $result;

    $titles = [
        'เด็กหญิง','เด็กชาย','นางสาว','นาง','นาย',
        'น.ส.','ด.ช.','ด.ญ.',
        'ดร.','ผศ.','รศ.','ศ.',
        'ม.ร.ว.','มรว.','ม.ล.',
        'ร.ต.ต.','ร.ต.ท.','ร.ต.อ.',
        'ด.ต.','ส.ต.ต.','ส.ต.ท.','ส.ต.อ.',
        'พ.ต.ต.','พ.ต.ท.','พ.ต.อ.',
        'พล.ต.','พล.ท.','พล.อ.'
    ];

    usort($titles, fn($a,$b)=> mb_strlen($b,'UTF-8') <=> mb_strlen($a,'UTF-8'));

    $escaped = array_map(fn($t)=>preg_quote($t,'/'),$titles);
    $pattern = '/^(' . implode('|',$escaped) . ')\s*/u';

    $remain = $fullName;

    if(preg_match($pattern,$fullName,$m)){
        $result['title'] = $m[1];
        $remain = preg_replace($pattern,'',$fullName,1);
        $remain = normalize_thai_name($remain);
    }

    if($remain==='') return $result;

    $parts = preg_split('/\s+/u',$remain);
    if(count($parts)==1){
        $result['first']=$parts[0];
        return $result;
    }

    $result['first']=array_shift($parts);
    $result['last']=implode(' ',$parts);
    return $result;
}

$input = $_POST['fullname'] ?? '';
$out = ['title'=>'','first'=>'','last'=>''];

if($_SERVER['REQUEST_METHOD']==='POST'){
    $out = split_title_first_last($input);
}

function h($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
?>

<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>โปรแกรมแยกคำนำหน้า ชื่อ สกุล</title>

<style>
:root{
  --bg1:#fff1f6;
  --bg2:#ffe4f0;
  --card:#ffffffcc;
  --stroke:#ffd0e3;
  --text:#3a0b22;
  --muted:#7c3a56;
  --accent:#ff4d8d;
  --accent2:#ff8bb3;
  --shadow: 0 18px 40px rgba(80,0,40,.12);
  --radius: 18px;
}
*{box-sizing:border-box}
body{
  margin:0;
  font-family:system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif;
  color:var(--text);
  min-height:100vh;
  display:flex;
  align-items:center;
  justify-content:center;
  background:linear-gradient(135deg,var(--bg1),var(--bg2));
  padding:28px;
}
.card{
  width:min(900px,100%);
  background:var(--card);
  border:1px solid var(--stroke);
  border-radius:var(--radius);
  box-shadow:var(--shadow);
  overflow:hidden;
}
.header{
  padding:18px;
  background:linear-gradient(135deg,#fff,#ffe7f2);
  border-bottom:1px solid var(--stroke);
}
.header h1{
  margin:0;
  font-size:18px;
}
.content{
  padding:20px;
}
.field{
  margin-bottom:15px;
}
.label{
  font-weight:700;
  font-size:14px;
  color:var(--muted);
  margin-bottom:6px;
}
.input{
  width:100%;
  padding:12px;
  border-radius:14px;
  border:1px solid #f0c2d6;
  font-size:15px;
}
.input:focus{
  border-color:var(--accent2);
  box-shadow:0 0 0 4px rgba(255,77,141,.15);
  outline:none;
}
.actions{
  margin-top:10px;
  display:flex;
  gap:10px;
}
.btn{
  border:none;
  border-radius:14px;
  padding:10px 16px;
  font-weight:800;
  cursor:pointer;
  font-size:14px;
}
.btn-primary{
  background:linear-gradient(135deg,var(--accent),var(--accent2));
  color:white;
}
.btn-ghost{
  background:#fff;
  border:1px solid #f0c2d6;
}
.result{
  margin-top:20px;
  display:grid;
  gap:12px;
}
.pill{
  border:1px solid var(--stroke);
  border-radius:14px;
  padding:12px;
  background:#fff;
}
.pill .k{
  font-size:12px;
  color:var(--muted);
  font-weight:700;
}
.pill .v{
  font-size:16px;
  font-weight:900;
}
</style>
</head>

<body>
<div class="card">
  <div class="header">
    <h1>โปรแกรมแยกคำนำหน้า • ชื่อ • สกุล</h1>
  </div>

  <div class="content">
    <form method="post">
      <div class="field">
        <div class="label">ชื่อสกุลแบบเต็ม</div>
        <input class="input" type="text" name="fullname" value="<?=h($input)?>">
      </div>

      <div class="actions">
        <button class="btn btn-primary" type="submit">แยกชื่อ-สกุล</button>
        <button class="btn btn-ghost" type="button" onclick="clearText()">ล้างค่า</button>
      </div>
    </form>

    <div class="result">
      <div class="pill">
        <div class="k">คำนำหน้า</div>
        <div class="v"><?= h($out['title']) ?: '—' ?></div>
      </div>
      <div class="pill">
        <div class="k">ชื่อ</div>
        <div class="v"><?= h($out['first']) ?: '—' ?></div>
      </div>
      <div class="pill">
        <div class="k">สกุล</div>
        <div class="v"><?= h($out['last']) ?: '—' ?></div>
      </div>
    </div>
  </div>
</div>

<script>
function clearText(){
  document.querySelector('input[name="fullname"]').value='';
}
</script>

</body>
</html>
