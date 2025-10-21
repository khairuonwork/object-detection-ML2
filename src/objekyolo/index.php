<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deteksi YOLO</title>
</head>
<style>
    body {
        font-family: Arial; margin: 20px; background: #f4f4f4;
    }
    h2 {
        color: #333;
    }
    table {
        border-collapse: collapse; width: 100%; background: #fff; box-shadow: 0 0 5px #ccc;
    }
    th, td {
        padding:  8px 12px; border: 1px solid #ddd; text-align: left; 
    }
    th {
        background: #007bff; color; #fff;
    }
    tr:nth-child(even) {
        background: #f9f9f9;
    }
</style>

<script>
    async function loadData() {
        try {
            const res = await fetch('get_data.php');
            const data = await res.json();
            let rows = '';

            data.foreach(d => {
                rows += `<tr>
                    <td>${d.id}</td>
                    <td>${d.class_name}</td>
                    <td>${(parseFloat(d.confidence)*100).toFixed(2)}%</td>
                    <td>${d.timestamp}</td>
                </tr>`;
            });
            document.getElementById('table-body').innerHTML = rows;
        } catch (error) {
            console.error('Error loading data:', error);
        }
    }
    window.onload = () => {
        loadData();
        setInterval(loadData, 5000);
    }
</script>
<body>
    <h2> Dashboard Realtime Deteksi Objek YOLO </h2>
    <p> Data akan diperbarui otomatis setiap 3 detik </p>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Kelas</th>
                <th>Akurasi</th>
                <th>Waktu</th>
            </tr>
        </thead>
        <tbody id="table-body">
            <tr><td colspan="4">Memuat data...</td></tr>
        </tbody>
    </table>
</body>
</html>