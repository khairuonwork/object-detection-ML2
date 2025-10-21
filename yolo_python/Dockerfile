# Menggunakan base image yang lebih kecil
FROM python:3.11-slim

# Menentukan wd (working directory) di dalam container
WORKDIR /app

# Menginstal dependensi sistem yang dibutuhkan oleh OpenCV headless
RUN apt-get update && apt-get install -y \
    libgl1 \
    libglib2.0-0 \
    # Membersihkan cache apt untuk menjaga ukuran image tetap kecil
    && rm -rf /var/lib/apt/lists/*

# Menyalin file requirements terlebih dahulu untuk memanfaatkan Docker layer caching
COPY requirements.txt .

# Menggabungkan semua perintah pip install menjadi satu layer
RUN pip install --upgrade pip --no-cache-dir \
    && pip install --no-cache-dir -r requirements.txt

# Menyalin sisa kode aplikasi
COPY . .

# Konfigurasi environment variables
ENV PYTHONUNBUFFERED=1
ENV FLASK_ENV=production

# Memberi tahu Docker bahwa container akan listen di port 5000
EXPOSE 5000

# Perintah untuk menjalankan aplikasi menggunakan Gunicorn
CMD ["gunicorn", "--bind", "0.0.0.0:5000", "app:app", "--workers=1", "--threads=4", "--timeout", "180" ]