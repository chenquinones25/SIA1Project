<?php
require 'config.php';

// ================== AJAX GET ==================
if(isset($_GET['action'])){
    if($_GET['action']==='getFeedback'){
        $res = $conn->query("SELECT * FROM feedback ORDER BY created_at DESC");
        $data = []; while($row=$res->fetch_assoc()) $data[]=$row;
        echo json_encode($data); exit;
    }
}

// ================== POST ==================
if($_SERVER['REQUEST_METHOD']==='POST'){
    $input=json_decode(file_get_contents('php://input'),true) ?: $_POST;
    if(($input['action']??'')==='addFeedback'){
        $text = $input['text'] ?? '';
        $stars = intval($input['stars'] ?? 0);
        $user_name = $_SESSION['username'];
        $stmt=$conn->prepare("INSERT INTO feedback(user_name,message,stars,created_at) VALUES (?,?,?,NOW())");
        $stmt->bind_param("ssi",$user_name,$text,$stars);
        $stmt->execute();
        echo json_encode(['success'=>true]); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Feedback</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<h2>Feedback</h2>
<div class="panel">
  <div>
    <span class="star" onclick="setStars(1)">★</span>
    <span class="star" onclick="setStars(2)">★</span>
    <span class="star" onclick="setStars(3)">★</span>
    <span class="star" onclick="setStars(4)">★</span>
    <span class="star" onclick="setStars(5)">★</span>
  </div>
  <form id="feedbackForm">
    <textarea id="feedbackText" placeholder="Your message…" required></textarea>
    <button type="submit">Submit Feedback</button>
  </form>
  <div id="feedbackList" style="margin-top:12px;"></div>
</div>

<script>
let stars=0;
function setStars(n){ stars=n; document.querySelectorAll('.star').forEach((s,i)=>s.classList.toggle('selected',i<n)); }

function loadFeedback(){
  fetch('?action=getFeedback').then(r=>r.json()).then(data=>{
    let html=''; data.forEach(f=> html+=`<div><b>${f.user_name}</b> (${f.stars}★) - ${f.message} <br><small>${f.created_at}</small></div>`);
    document.getElementById('feedbackList').innerHTML=html;
  });
}
loadFeedback();

document.getElementById('feedbackForm').addEventListener('submit',e=>{
  e.preventDefault();
  const text=document.getElementById('feedbackText').value.trim();
  if(!text) return;
  fetch('',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'addFeedback',text,stars})})
    .then(()=>{ document.getElementById('feedbackText').value=''; stars=0; setStars(0); loadFeedback(); });
});
</script>
</body>
</html>
