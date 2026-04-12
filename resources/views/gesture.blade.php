<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Gesture AI Pro</title>
<script src="https://cdn.tailwindcss.com"></script>

<script src="https://cdn.jsdelivr.net/npm/@mediapipe/hands/hands.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@mediapipe/drawing_utils/drawing_utils.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@mediapipe/camera_utils/camera_utils.js"></script>
</head>

<body class="bg-gradient-to-br from-slate-900 via-gray-900 to-black text-white min-h-screen p-6">

<div class="max-w-5xl mx-auto">

<h1 class="text-4xl font-bold text-center mb-6">🤖 Gesture AI Pro</h1>

<div class="text-center mb-6 space-x-4">

<a href="{{ url('/') }}"
class="bg-gray-600 px-6 py-3 rounded-xl hover:bg-gray-700 inline-block">
← Kembali
</a>

<button onclick="startAI()" class="bg-green-600 px-6 py-3 rounded-xl">
Mulai AI
</button>

<button onclick="stopAI()" class="bg-red-600 px-6 py-3 rounded-xl">
Stop AI
</button>

</div>

<div id="detectedText" class="text-center text-2xl text-green-400 font-bold mb-8"></div>

<!-- FORM -->
<div class="bg-white/5 p-6 rounded-xl mb-8">
<h2 class="text-xl mb-4">Tambah Gesture</h2>
<div class="flex gap-4">
<input id="name" placeholder="Nama"
class="flex-1 px-4 py-2 bg-white/10 rounded">
<input id="pattern" placeholder="1,0,0,0"
class="flex-1 px-4 py-2 bg-white/10 rounded">
<input id="text" placeholder="Text output"
class="flex-1 px-4 py-2 bg-white/10 rounded">
<button onclick="addGesture()"
class="bg-blue-600 px-6 py-2 rounded">
Tambah
</button>
</div>
</div>

<div id="gestureList" class="grid md:grid-cols-2 gap-6"></div>

</div>

<!-- LOADING OVERLAY -->
<div id="loadingOverlay"
class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-[999]">
<div class="bg-white/10 backdrop-blur-lg px-8 py-6 rounded-2xl text-center">
<div class="animate-spin rounded-full h-12 w-12 border-t-4 border-white border-opacity-75 mx-auto mb-4"></div>
<p class="text-white font-semibold">Memproses...</p>
</div>
</div>

<!-- CAMERA -->
<div id="cameraContainer"
class="hidden fixed top-20 left-20 w-[600px] rounded-2xl overflow-hidden shadow-2xl border-2 border-white z-50 cursor-move">

<video id="video" class="w-full" autoplay playsinline></video>
<canvas id="canvas" class="absolute top-0 left-0"></canvas>

</div>

<script>

let lastDetectedTime = 0;
let detectionDelay = 2000; // 1.5 detik cooldown

let stableCount = 0;
let requiredStable = 8; // harus konsisten 5 frame
let lastGestureCandidate = null;

let hands;
let camera;
let gestureData=[];
let lastSpoken=null;
let noHandTimer=null;

/* LOADING */
function showLoading(){
document.getElementById("loadingOverlay").classList.remove("hidden");
}

function hideLoading(){
document.getElementById("loadingOverlay").classList.add("hidden");
}

/* LOAD DATA */
async function loadGestures(){
const res=await fetch('/gestures');
gestureData=await res.json();
renderGestures();
}

function renderGestures(){
let html="";
gestureData.forEach(g=>{

const statusColor = g.active ? "bg-green-600" : "bg-gray-600";
const statusText = g.active ? "ON" : "OFF";

html+=`
<div class="bg-white/5 p-4 rounded-xl">
<h3 class="font-bold">${g.name}</h3>
<p class="text-sm">Pattern: ${g.pattern}</p>

<input id="text-${g.name}" value="${g.text}"
class="w-full mt-2 px-2 py-1 bg-white/10 rounded">

<div class="flex justify-between mt-3">

<button onclick="toggleGesture('${g.name}', ${g.active})"
class="${statusColor} px-3 py-1 rounded">
${statusText}
</button>

<button onclick="updateGesture('${g.name}')"
class="bg-blue-600 px-3 py-1 rounded">Update</button>

<button onclick="deleteGesture('${g.name}')"
class="bg-red-600 px-3 py-1 rounded">Delete</button>

</div>
</div>
`;
});

document.getElementById("gestureList").innerHTML=html;
}

/* ADD */
async function addGesture(){

showLoading();

const nameInput = document.getElementById("name");
const textInput = document.getElementById("text");
const patternInput = document.getElementById("pattern");

await fetch('/add-gesture',{
method:'POST',
headers:{
'Content-Type':'application/json',
'X-CSRF-TOKEN':'{{ csrf_token() }}'
},
body:JSON.stringify({
name: nameInput.value.trim(),
text: textInput.value.trim(),
pattern: patternInput.value.split(',').map(x => Number(x.trim()))
})
});

nameInput.value="";
textInput.value="";
patternInput.value="";

await loadGestures();

setTimeout(()=>{ hideLoading(); },500);
}

/* ON/OFF */
async function toggleGesture(name, currentStatus){

showLoading();

await fetch('/update-gesture',{
method:'POST',
headers:{
'Content-Type':'application/json',
'X-CSRF-TOKEN':'{{ csrf_token() }}'
},
body:JSON.stringify({
name,
active: !currentStatus
})
});

await loadGestures();

setTimeout(()=>{ hideLoading(); },500);
}

/* UPDATE */
async function updateGesture(name){
showLoading();

await fetch('/update-gesture',{
method:'POST',
headers:{
'Content-Type':'application/json',
'X-CSRF-TOKEN':'{{ csrf_token() }}'
},
body:JSON.stringify({
name,
text:document.getElementById("text-"+name).value,
active:true
})
});

await loadGestures();

setTimeout(()=>{ hideLoading(); },500);
}

/* DELETE */
async function deleteGesture(name){

if(!confirm("Yakin ingin menghapus gesture ini?")) return;

showLoading();

await fetch('/delete-gesture',{
method:'POST',
headers:{
'Content-Type':'application/json',
'X-CSRF-TOKEN':'{{ csrf_token() }}'
},
body:JSON.stringify({name})
});

await loadGestures();

setTimeout(()=>{ hideLoading(); },500);
}

/* START AI */
async function startAI(){

if(camera) return;

await loadGestures();

const container=document.getElementById("cameraContainer");
container.classList.remove("hidden");

dragElement(container);

const video=document.getElementById("video");
const canvas=document.getElementById("canvas");
const ctx=canvas.getContext("2d");

hands=new Hands({
locateFile:file=>
`https://cdn.jsdelivr.net/npm/@mediapipe/hands/${file}`
});

hands.setOptions({
maxNumHands:1,
modelComplexity:1,
minDetectionConfidence:0.8,
minTrackingConfidence:0.8
});

hands.onResults(results=>{

canvas.width=video.videoWidth;
canvas.height=video.videoHeight;
ctx.clearRect(0,0,canvas.width,canvas.height);

if(results.multiHandLandmarks){

clearTimeout(noHandTimer);

for(const landmarks of results.multiHandLandmarks){

drawConnectors(ctx, landmarks, HAND_CONNECTIONS,
{color:'#ffffff', lineWidth:4});

drawLandmarks(ctx, landmarks,
{color:'#FF0000', lineWidth:2});

detectGesture(landmarks);
}

}else{
noHandTimer=setTimeout(()=>{
lastSpoken=null;
document.getElementById("detectedText").innerText="";
},800);
}

});

camera=new Camera(video,{
onFrame:async()=>{
await hands.send({image:video});
},
width:640,
height:480
});

camera.start();
}

/* STOP */
function stopAI(){
if(camera){
camera.stop();
camera=null;
}
document.getElementById("cameraContainer").classList.add("hidden");
lastSpoken=null;
}

/* DETECT */
function detectGesture(landmarks){

const fingers=[];
const tips=[8,12,16,20];
const pips=[6,10,14,18];

for(let i=0;i<4;i++){
fingers.push(landmarks[tips[i]].y < landmarks[pips[i]].y ? 1 : 0);
}

let detectedName = null;
let detectedText = null;

gestureData.forEach(g=>{
let match=true;
if(!g.active) return;

for(let i=0;i<g.pattern.length;i++){
if(g.pattern[i]!=fingers[i]){ match=false; break; }
}

if(match){
detectedName = g.name;
detectedText = g.text;
}
});

// 🔥 STABILIZER
if(detectedName === lastGestureCandidate){
stableCount++;
}else{
stableCount = 0;
lastGestureCandidate = detectedName;
}

// harus stabil dulu
if(stableCount < requiredStable) return;

// 🔥 COOLDOWN
let now = Date.now();
if(now - lastDetectedTime < detectionDelay) return;

// 🔥 EKSEKUSI
if(detectedName && lastSpoken !== detectedName){

speak(detectedText);
document.getElementById("detectedText").innerText = detectedText;

lastSpoken = detectedName;
lastDetectedTime = now;
}
}

/* SPEAK */
function speak(text){
const speech=new SpeechSynthesisUtterance(text);
speech.lang="id-ID";
window.speechSynthesis.speak(speech);
}

/* DRAG */
function dragElement(elmnt){
let pos1=0,pos2=0,pos3=0,pos4=0;
elmnt.onmousedown=function(e){
e.preventDefault();
pos3=e.clientX; pos4=e.clientY;
document.onmouseup=function(){document.onmouseup=null;document.onmousemove=null;}
document.onmousemove=function(e){
e.preventDefault();
pos1=pos3-e.clientX; pos2=pos4-e.clientY;
pos3=e.clientX; pos4=e.clientY;
elmnt.style.top=(elmnt.offsetTop-pos2)+"px";
elmnt.style.left=(elmnt.offsetLeft-pos1)+"px";
}
}
}

loadGestures();

</script>

</body>
</html>