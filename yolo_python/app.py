from flask import Flask, Response
from ultralytics import YOLO
import numpy as np
import cv2
import time
import requests
from datetime import datetime

app = Flask(__name__)
model = YOLO('yolo11_model.pt')

# URL untuk DroidCam dan API PHP
DROIDCAM_HTTP = ["http://192.168.255.61:4747/video"]
PHP_API_URL = "http://php_apache/objekyolo/save_detection.php"

def try_open_camera():
    """
    Fungsi ini sekarang hanya mencoba membuka stream video dari DroidCam.
    """
    for url in DROIDCAM_HTTP:
        cap = cv2.VideoCapture(url)
        if cap.isOpened():
            print(f"DroidCam opened successfully at url: {url}")
            return cap
    
    # Jika loop selesai tanpa berhasil membuka kamera
    print("Could not open DroidCam. Please check the URL and ensure the DroidCam server is running.")
    return None

def send_to_php(detections):
    """
    Mengirim data deteksi ke API PHP.
    """
    try:
        payload = {'detections': detections}
        headers = {'Content-Type': 'application/json'}
        response = requests.post(PHP_API_URL, json=payload, headers=headers, timeout=5)
        print(f"Sent to PHP: {payload} | Response: {response.status_code} - {response.text}")
    except requests.exceptions.RequestException as e:
        print(f"Error sending data to PHP: {e}")

def generate_frames():
    """
    Generator untuk stream video, melakukan deteksi YOLO, dan mengirim data.
    """
    cap = None
    last_sent = 0
    while True:
        if cap is None or not cap.isOpened():
            print("Camera not opened, attempting to connect to DroidCam...")
            cap = try_open_camera()
            time.sleep(2) # Beri jeda 2 detik sebelum mencoba lagi
            
            if not cap:
                # Membuat frame hitam dengan teks error jika kamera tidak ditemukan
                error_frame = np.zeros((480, 640, 3), dtype=np.uint8)
                cv2.putText(error_frame, "Connecting to DroidCam...", (110, 240), cv2.FONT_HERSHEY_SIMPLEX, 1, (255, 255, 255), 2)
                ret, buffer = cv2.imencode('.jpg', error_frame)
                frame_bytes = buffer.tobytes()
                yield (b'--frame\r\n'
                       b'Content-Type: image/jpeg\r\n\r\n' + frame_bytes + b'\r\n')
                continue

        success, frame = cap.read()
        if not success:
            print("Failed to read frame from DroidCam, reconnecting...")
            cap.release()
            cap = None
            continue

        # Lakukan deteksi dengan model YOLO
        results = model(frame, conf=0.6, iou=0.5)
        detections = []

        for r in results:
            for box in r.boxes:
                class_id = int(box.cls[0])
                conf = float(box.conf[0])
                class_name = model.names[class_id]
                if conf >= 0.6:
                    detections.append({
                        'class_name': class_name,
                        'confidence': conf,
                        'timestamp': datetime.now().strftime("%Y-%m-%d %H:%M:%S")
                    })
        
        # Kirim deteksi ke PHP setiap 5 detik jika ada deteksi
        if detections and (time.time() - last_sent) > 5:
            send_to_php(detections)
            last_sent = time.time()
        
        # Gambar hasil deteksi pada frame
        annotated_frame = results[0].plot()

        # Encode frame sebagai JPEG untuk streaming
        ret, buffer = cv2.imencode('.jpg', annotated_frame)
        if not ret:
            continue
        frame_bytes = buffer.tobytes()
        yield (b'--frame\r\n'
               b'Content-Type: image/jpeg\r\n\r\n' + frame_bytes + b'\r\n')

# Route untuk halaman utama API
@app.route('/')
def home():
    return {"message": "YOLO DroidCam Flask API is running."}

# Route untuk video stream
@app.route('/video_feed')
def video_feed():
    return Response(generate_frames(), mimetype='multipart/x-mixed-replace; boundary=frame')

if __name__ == '__main__':
    app.run(host="0.0.0.0", port=5000, debug=True)

