    </main>

    <footer id="main-footer">
        <p>&copy; 2025 ConcertNaja (คอนเสิร์ตนะจ๊ะ) 💖 All rights reserved.</p>
    </footer>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <style>
        /* ✅ Footer Theme สำหรับ ConcertNaja */
        html, body {
            height: 100%;
            margin: 0;
        }

        body {
            display: flex;
            flex-direction: column;
            background: linear-gradient(to bottom right, #f7f4ff, #fff5fb);
            font-family: 'Kanit', sans-serif;
        }

        main {
            flex: 1;
        }

        footer#main-footer {
            background: linear-gradient(to right, #f7b3e3, #b5c9ff);
            color: #2d2d2d;
            text-align: center;
            padding: 15px 0;
            font-size: 0.95rem;
            font-weight: 500;
            box-shadow: 0 -2px 6px rgba(0, 0, 0, 0.08);
            border-top: 1px solid rgba(255,255,255,0.4);
        }

        footer#main-footer p {
            margin: 0;
        }
    </style>
</body>
</html>

<?php
// ปิดการเชื่อมต่อฐานข้อมูลหลัก
if (isset($link) && $link) {
    mysqli_close($link);
}
?>
