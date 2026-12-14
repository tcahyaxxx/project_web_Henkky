<?php
session_start();

require_once __DIR__ . '/koneksi.php';

// Query ambil data produk
$sql = "SELECT nama_menu, harga, gambar FROM Menu";
$stmt = $pdo->query($sql);
$menu = $stmt ? $stmt->fetchAll() : [];

// Hitung isi cart
$total_items = 0;

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $total_items += $item['qty'];
    }
}
?>

$host = "mysql-21d1be3d-henkkytc-8bbc.f.aivencloud.com";
$port = 17810;
$user = "avnadmin";
$pass = "AVNS_2xlsldcrdVN4TROv3nR";
$db   = "defaultdb"; 
>>>>>>> 40c31a64272672d1816caaffc2f8da54d58710c9

try {
    // Koneksi pakai PDO
    $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,   // error -> exception
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // fetch assoc
    ]);
} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}

// Query ambil data produk
$sql = "SELECT nama_menu, harga, gambar FROM Menu";
$stmt = $pdo->query($sql);
$menu = $stmt ? $stmt->fetchAll() : [];

// Hitung isi cart
$total_items = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $total_items += $item['qty'];
    }
}
?>
<?php

// Ganti bagian notifikasi di index.php dengan kode ini:
$notification = $_SESSION['notification'] ?? null;
$notification_type = $_SESSION['notification_type'] ?? 'success';
unset($_SESSION['notification'], $_SESSION['notification_type']);

if ($notification): ?>
<!-- Notification Toast -->
<div class="notification-toast" id="notification" style="
    position: fixed;
    top: 80px;
    right: 20px;
    z-index: 10000;
    background: linear-gradient(135deg, #2ab573, #1e8a5a);
    color: white;
    padding: 16px 20px;
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(42, 181, 115, 0.4);
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 300px;
    animation: slideInRight 0.5s ease-out;
    font-family: 'Montserrat', sans-serif;
    font-weight: 500;
">
    <!-- Icon -->
    <div style="
        width: 24px;
        height: 24px;
        background: rgba(255,255,255,0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    ">✓</div>
    
    <!-- Message -->
    <span style="flex: 1;"><?= htmlspecialchars($notification) ?></span>
    
    <!-- Close Button -->
    <button onclick="closeNotification()" style="
        background: none;
        border: none;
        color: white;
        font-size: 20px;
        cursor: pointer;
        opacity: 0.8;
        padding: 0;
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        transition: all 0.2s ease;
    " onmouseover="this.style.opacity='1'; this.style.background='rgba(255,255,255,0.2)'" 
       onmouseout="this.style.opacity='0.8'; this.style.background='none'">&times;</button>
</div>

<style>
@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(100%);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes slideOutRight {
    from {
        opacity: 1;
        transform: translateX(0);
    }
    to {
        opacity: 0;
        transform: translateX(100%);
    }
}
</style>

<script>
function closeNotification() {
    const notification = document.getElementById('notification');
    if (notification) {
        notification.style.animation = 'slideOutRight 0.3s ease-out';
        setTimeout(() => {
            notification.remove();
        }, 300);
    }
}

// Auto hide setelah 4 detik
setTimeout(() => {
    closeNotification();
}, 4000);
</script>
<?php endif; ?>

<!DOCTYPE html>
   <html lang="en">
   <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">

      <!--=============== FAVICON ===============-->
      <link rel="shortcut icon" href="img/favicon.png" type="image/x-icon">

      <!--=============== REMIXICONS ===============-->
      <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css">

      <!--=============== SWIPER CSS ===============-->
      <link rel="stylesheet" href="css/swiper-bundle.min.css">

      <!--=============== CSS ===============-->
      <link rel="stylesheet" href="css/styles.css">

      <title>Responsive coffee website - Bedimcode</title>
   </head>
   <body>
      <!--==================== HEADER ====================-->
      <header class="header" id="header">
  <nav class="nav container">
    <a href="#" class="nav__logo">BESKEM'S</a>

    <div class="nav__menu" id="nav-menu">
      <ul class="nav__list">
        <li><a href="#home" class="nav__link">Home</a></li>
        <li><a href="#popular" class="nav__link">Popular</a></li>
        <li><a href="#about" class="nav__link">About Us</a></li>
        <li><a href="#products" class="nav__link">Products</a></li>
        <li><a href="#contact" class="nav__link">Contact</a></li>
       <li><a href="cart.php" class="nav__link">🛒 Cart (<?= $total_items ?>)</a></li>

        <?php if (isset($_SESSION['user'])): ?>
          <li class="nav__link">👋 Halo, <?= htmlspecialchars($_SESSION['user']['nama']) ?></li>
          <li><a href="logout.php" class="nav__link">Logout</a></li>
        <?php else: ?>
          <li><a href="auth.php?mode=login" class="nav__link">Login</a></li>
        <?php endif; ?>
      </ul>
      <i class="ri-close-line nav__close" id="nav-close"></i>
    </div>

    <div class="nav__toggle" id="nav-toggle">
      <i class="ri-menu-line"></i>
    </div>
  </nav>
</header>
      <!--==================== MAIN ====================-->
      <main class="main">
         <!--==================== HOME ====================-->
         <section class="home section" id="home">
            <div class="home__container container grid">
               <h1 class="home__title">COLD COFFEE</h1>

               <div class="home__images">
                  <div class="home__shape"></div>
                     <img src="img/home-splash.png" alt="image" class="home__splash">
                     <img src="img/bean-img.png" alt="image" class="home__bean-2">
                     <img src="img/home-coffee.png" alt="image" class="home__coffee">
                     <img src="img/bean-img.png" alt="image" class="home__bean-1">
                     <img src="img/ice-img.png" alt="image" class="home__ice-1">
                     <img src="img/ice-img.png" alt="image" class="home__ice-2">
                     <img src="img/leaf-img.png" alt="image" class="home__leaf">
                  </div>

                  <img src="img/home-sticker.svg" alt="image" class="home__sticker">

                  <div class="home__data">
                     <p class="home__description">
                        Find delicious hot and cold coffees with the 
                        best varieties, calm the pleasure and enjoy 
                        a good coffee, order now.
                     </p>

                     <a href="#about" class="button">Learn More</a>
                  </div>
               </div>
            </div>
         </section>

         <!--==================== POPULAR ====================-->
         <section class="popular section" id="popular">
            <div class="popular__container container">
               <h2 class="section__title">POPULAR <br> CREATIONS</h2>
               
               <div class="popular__swiper swiper">
                  <div class="swiper-wrapper">
                     <article class="popular__card swiper-slide">
                        <div class="popular__images">
                           <div class="popular__shape"></div>
                           <img src="img/bean-img.png" alt="image" class="popular__bean-1">
                           <img src="img/bean-img.png" alt="image" class="popular__bean-2">
                           <img src="img/popular-coffee-1.png" alt="image" class="popular__coffee">
                        </div>

                        <div class="popular__data">
                           <h2 class="popular__name">VANILLA LATTE</h2>

                           <p class="popular__description">
                              Indulge in the simplicity of our delicious cold brew coffee.
                           </p>

                           <a href="#contact" class="button button-dark">Order now: $19.90</a>
                        </div>
                     </article>

                     <article class="popular__card swiper-slide">
                        <div class="popular__images">
                           <div class="popular__shape"></div>
                           <img src="img/bean-img.png" alt="image" class="popular__bean-1">
                           <img src="img/bean-img.png" alt="image" class="popular__bean-2">
                           <img src="img/popular-coffee-2.png" alt="image" class="popular__coffee">
                        </div>

                        <div class="popular__data">
                           <h2 class="popular__name">CLASSIC COFFEE</h2>

                           <p class="popular__description">
                              Indulge in the simplicity of our delicious cold brew coffee.
                           </p>

                           <a href="#contact" class="button button-dark">Order now: $19.90</a>
                        </div>

                     </article>
                                          
                     <article class="popular__card swiper-slide">
                        <div class="popular__images">
                           <div class="popular__shape"></div>
                           <img src="img/bean-img.png" alt="image" class="popular__bean-1">
                           <img src="img/bean-img.png" alt="image" class="popular__bean-2">
                           <img src="img/popular-coffee-3.png" alt="image" class="popular__coffee">
                        </div>

                        <div class="popular__data">
                           <h2 class="popular__name">MOCHA COFFEE</h2>

                           <p class="popular__description">
                              Indulge in the simplicity of our delicious cold brew coffee.
                           </p>

                           <a href="#contact" class="button button-dark">Order now: $19.90</a>
                        </div>
                     </article>
                  </div>
               </div>
            </div>
         </section>

         <!--==================== ABOUT ====================-->
         <section class="about section" id="about">
            <div class="about__container container grid">
               <div class="about__data">
                  <h2 class="section__title">LEARN MORE <br> ABOUT US</h2>

                  <p class="about__description">
                     Welcome to Beskem', where coffee is pure passion. 
                     From bean to cup, we are dedicated to delivering 
                     excellence in every sip. Join us on a journey of 
                     flavor and quality, crafted with love to create the 
                     ultimate coffee experience.
                  </p>

                  <a href="#popular" class="button">The Best Coffees</a>
               </div>

               <div class="about__images">
                  <div class="about__shape"></div>
                  <img src="img/leaf-img.png" alt="image" class="about__leaf-1">
                  <img src="img/leaf-img.png" alt="image" class="about__leaf-2">
                  <img src="img/about-coffee.png" alt="image" class="about__coffee">
               </div>
            </div>
         </section>

<!--==================== PRODUCTS ====================-->
<section class="products section" id="products">
    <h2 class="section__title">THE MOST <br> REQUESTED</h2>

    <div class="products__container container grid">
        <?php if (!empty($menu)): ?>
            <?php foreach ($menu as $row): ?>
                <article class="products__card">
                    <div class="products__images">
                        <div class="products__shape"></div>
                        <img src="img/ice-img.png" alt="image" class="products__ice-1">
                        <img src="img/ice-img.png" alt="image" class="products__ice-2">

                        <!-- ambil gambar langsung dari kolom 'gambar' -->
                        <img src="<?= htmlspecialchars($row['gambar']) ?>" 
                             alt="<?= htmlspecialchars($row['nama_menu']) ?>" 
                             class="products__coffee">
                    </div>

                    <div class="products__data">
                        <h3 class="products__name">
                            <?= htmlspecialchars($row['nama_menu']) ?>
                        </h3>
                        
                        <!-- Container untuk harga dan tombol dalam satu baris -->
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 1.25rem;">
                            <span class="products__price">
                                Rp<?= number_format($row['harga'], 0, ',', '.') ?>
                            </span>
                            
                            <form action="tambah_cart.php" method="post" style="margin: 0;">
                                <input type="hidden" name="nama_menu" value="<?= htmlspecialchars($row['nama_menu']) ?>">
                                <input type="hidden" name="harga" value="<?= $row['harga'] ?>">
                                <input type="hidden" name="gambar" value="<?= htmlspecialchars($row['gambar']) ?>">
                                <button type="submit" class="products__button">
                                    <i class="ri-shopping-bag-3-fill"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Tidak ada menu tersedia.</p>
        <?php endif; ?>
    </div>
</section>
         <!--==================== CONTACT ====================-->
         <section class="contact section" id="contact">
            <h2 class="section__title">CONTAC US</h2>

            <div class="contact__container container grid">
               <div class="contact__info grid">
                  <div>
                     <h3 class="contact__title">Write Us</h3>

                     <div class="contact__title">
                        <a href="https://api.whatsapp.com/send?phone=6281932950241&text=Hello, more information!" trget="_blank" class="contact__sosial-link">
                           <i class="ri-whatsapp-fill"></i>
                        </a>

                         <a href="https://m.me/bedimcode" trget="_blank" class="contact__sosial-link">
                           <i class="ri-messenger-fill"></i>
                        </a>

                         <a href="https://t.me/telegram" trget="_blank" class="contact__sosial-link">
                           <i class="ri-telegram-2-fill"></i>
                        </a>
                     </div>
                  </div>

                  <div>
                     <h3 class="contact__title">Location</h3>

                     <address class="contact__addess">
                        PAKUNDEN - KEDIRI <br>
                     </address>

                     <a href="https://maps.app.goo.gl/tcTPH96e9UbUMW866" class="contact__map">
                        <i class="ri-map-pin-2-fill"></i>
                        <span>View On Map</span>
                     </a>
                  </div>
               </div>

               <div class="contact__info grid">
                  <div>
                     <h3 class="contact__title">Delivery</h3>

                     <address class="contact__address">
                        081932950241 <br>
                     </address>
                  </div>

                  <div>
                     <h3 class="contact__title">Attention</h3>

                     <address class="contact__address">
                        SETIAP HARI <br> 
                        24 JAM
                     </address>
                  </div>
               </div>

               <div class="contact__images">
                  <div class="contact__shape"></div>
                  <img src="img/contact-delivery.png" alt="image" class="contact__delivery">
               </div>
            </div>
         </section>
      </main>

      <!--==================== FOOTER ====================-->
      <footer class="footer">
         <div class="footer__container container grid">
            <div>
               <h3 class="footer__social">social</h3>

               <div class="footer__social">
                  <a href="https://www.facebook.com/" target="_blank " class="footer__social-link">
                     <i class="ri-facebook-circle-fill"></i>
                  </a>
                  <a href="https://www.instagram.com/2hnky_" target="_blank " class="footer__social-link">
                     <i class="ri-instagram-fill"></i>
                  </a>
                  <a href="https://twitter.com/" target="_blank " class="footer__social-link">
                     <i class="ri-twitter-x-fill"></i>
                   </a>
               </div>
            </div>

            <div>
               <h3 class="footer__social">Payment Methods</h3>

               <div class="footer__pay">
                  <img src="img/footer-card-1.png" alt="image" class="footer__pay-card">
                  <img src="img/footer-card-2.png" alt="image" class="footer__pay-card">
                  <img src="img/footer-card-3.png" alt="image" class="footer__pay-card">
                  <img src="img/footer-card-4.png" alt="image" class="footer__pay-card">
               </div>
            </div>

            <div>
               <h3 class="footer__social">Subscribe For Discounts</h3>

               <form action="" class="footer__form">
                  <input type="email" placeholder="Email" class="footer__input">
                  <button type="submit" class="footer__button button">Subscribe</button>
               </form>
            </div>
         </div>

         <span class="footer__copy">
            &#169; All Rights Reserved By Cahzya_
         </span>
      </footer>

      <!--========== SCROLL UP ==========-->
      <a href="#" class="scrollup" id="scroll-up">
         <i class="ri-arrow-up-line"></i>
      </a>

      <!--=============== SCROLLREVEAL ===============-->
      <script src="js/scrollreveal.min.js"></script>

      <!--=============== SWIPER JS ===============-->
      <script src="js/swiper-bundle.min.js"></script>

      <!--=============== MAIN JS ===============-->
      <script src="js/main.js"></script>
   </body>
</html>