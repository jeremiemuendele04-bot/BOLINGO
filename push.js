const PUBLIC_VAPID_KEY = "BM56XgnybVuhKwmliXziYLnmcau7uuNzx0o8dArFCJVkSVYg-dkaYpaQ7rWJeSxTZ00LocP_ezZM6XvOkxaruW4";

function urlBase64ToUint8Array(base64String){
    const padding = "=".repeat((4 - base64String.length % 4) % 4);
    const base64 = (base64String + padding)
        .replace(/-/g, "+")
        .replace(/_/g, "/");

    const rawData = atob(base64);
    return Uint8Array.from([...rawData].map(c => c.charCodeAt(0)));
}

async function initPush(){
    if(!("serviceWorker" in navigator)) return;

    const reg = await navigator.serviceWorker.register("/sw.js");

    const permission = await Notification.requestPermission();
    if(permission !== "granted") return;

    const sub = await reg.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: urlBase64ToUint8Array(PUBLIC_VAPID_KEY)
    });

    await fetch("/save_push.php",{
        method: "POST",
        headers: { "Content-Type":"application/json" },
        body: JSON.stringify(sub)
    });
}

document.addEventListener("DOMContentLoaded", initPush);
