<?php
// index.php
include 'config.php';

// --- SEARCH LOGIC ---
$where_clauses = ["1=1"];
$params = [];
$types = "";

// 1. Keyword Search
if(!empty($_GET['q'])){
    $q = "%" . $_GET['q'] . "%";
    $where_clauses[] = "(l.location LIKE ? OR p.name LIKE ? OR l.property_type LIKE ?)";
    $params[] = $q; $params[] = $q; $params[] = $q;
    $types .= "sss";
}

// 2. Status Filter
if(!empty($_GET['status']) && $_GET['status'] != 'ALL'){
    $where_clauses[] = "l.status = ?";
    $params[] = $_GET['status'];
    $types .= "s";
}

$where_sql = implode(" AND ", $where_clauses);

$query = "SELECT l.*, p.name as phase_name 
          FROM lots l 
          LEFT JOIN phases p ON l.phase_id = p.id 
          WHERE $where_sql 
          ORDER BY l.status = 'AVAILABLE' DESC, l.id DESC";

$stmt = $conn->prepare($query);
if(!empty($params)){
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JEJ Surveying Services | Find Your Dream Property</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;700;800;900&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <link rel="stylesheet" href="assets/modern.css">

    <style>
        html { scroll-behavior: smooth; }

        /* --- HEADER & HERO STYLES --- */
        .nav {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 10px 5%;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }

        .nav-brand {
            font-size: 20px;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }

        .hero {
            /* CHANGED from height to min-height to prevent overflow */
            min-height: 600px;
            height: auto; 
            
            background: linear-gradient(135deg, rgba(20, 40, 20, 0.85) 0%, rgba(46, 125, 50, 0.7) 100%), url('back.png');
            background-size: cover; 
            background-position: center;
            background-attachment: fixed;
            display: flex; flex-direction: column; justify-content: center; align-items: center;
            text-align: center; color: white; 
            padding: 40px 20px; /* Added more padding */
            margin-top: 0;
            padding-top: 120px; /* Extra top padding for fixed nav */
        }
        
        .hero h1 { 
            font-size: 56px; font-weight: 900; margin-bottom: 20px; 
            letter-spacing: -1.5px; text-shadow: 0 10px 30px rgba(0,0,0,0.4); 
            line-height: 1.1;
        }
        .hero p { 
            font-size: 20px; font-weight: 500; opacity: 0.95; 
            margin-bottom: 40px; max-width: 700px; line-height: 1.6;
            text-shadow: 0 2px 5px rgba(0,0,0,0.3);
        }

        /* Search Bar */
        .search-box {
            background: rgba(255, 255, 255, 0.98); 
            padding: 12px; border-radius: 60px; 
            display: flex; gap: 10px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3); 
            width: 100%; max-width: 900px;
            flex-wrap: wrap; align-items: center;
            border: 4px solid rgba(255,255,255,0.3);
            backdrop-filter: blur(5px);
        }
        
        .search-input-group { flex: 1; position: relative; min-width: 220px; }
        .search-input-group i { 
            position: absolute; left: 25px; top: 50%; transform: translateY(-50%); 
            color: var(--primary); font-size: 18px;
        }
        
        .search-input {
            width: 100%; padding: 18px 20px 18px 55px; border: none; outline: none;
            border-radius: 50px; background: transparent; 
            font-size: 15px; font-weight: 600; color: #2D3748;
        }
        .search-input::placeholder { color: #A0AEC0; }
        
        .divider-vertical { width: 1px; height: 30px; background: #E2E8F0; display: block; }

        .search-btn {
            background: var(--primary-gradient); color: white; border: none; padding: 18px 45px;
            border-radius: 50px; font-weight: 700; cursor: pointer; transition: 0.3s;
            box-shadow: 0 4px 15px rgba(46,125,50,0.4); font-size: 15px;
            text-transform: uppercase; letter-spacing: 0.5px;
        }
        .search-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(46,125,50,0.5); }

        /* Rest of Page Styles */
        .container { max-width: 1200px; margin: 0 auto; padding: 80px 20px; }
        .section-title { 
            font-size: 32px; font-weight: 800; color: var(--dark); margin-bottom: 40px; 
            text-align: center; position: relative; display: block; border: none; padding: 0;
        }
        .section-title::after {
            content: ''; display: block; width: 60px; height: 5px; 
            background: var(--primary); margin: 15px auto 0; border-radius: 10px;
        }

        .property-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 35px; }

        .prop-card {
            background: white; border-radius: 20px; overflow: hidden; border: 1px solid #EDF2F7;
            box-shadow: var(--shadow-soft); transition: all 0.4s ease;
            position: relative; display: flex; flex-direction: column; top: 0;
        }
        .prop-card:hover { transform: translateY(-10px); box-shadow: var(--shadow-hover); }
        
        .prop-img-box { height: 240px; position: relative; overflow: hidden; }
        .prop-img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s; }
        .prop-card:hover .prop-img { transform: scale(1.1); }
        
        .prop-badge {
            position: absolute; top: 15px; right: 15px; padding: 8px 16px; border-radius: 30px;
            font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2); backdrop-filter: blur(4px);
        }
        .badge-AVAILABLE { background: rgba(198, 246, 213, 0.95); color: #22543D; }
        .badge-RESERVED { background: rgba(254, 235, 200, 0.95); color: #744210; }
        .badge-SOLD { background: rgba(254, 215, 215, 0.95); color: #822727; }

        .prop-info { padding: 25px; flex: 1; display: flex; flex-direction: column; }
        .prop-loc { font-size: 13px; color: #718096; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; display: flex; align-items: center; gap: 6px; }
        .prop-title { font-size: 20px; font-weight: 800; color: var(--dark); margin-bottom: 15px; line-height: 1.4; }
        
        .prop-stats { display: flex; gap: 15px; margin-bottom: 25px; font-size: 13px; color: #4A5568; padding-bottom: 20px; border-bottom: 1px solid #EDF2F7; }
        .prop-stat { display: flex; align-items: center; gap: 6px; font-weight: 600; }
        
        .prop-price { font-size: 24px; font-weight: 800; color: var(--primary); margin-top: auto; display: flex; justify-content: space-between; align-items: center; }
        .btn-view {
            width: 40px; height: 40px; border-radius: 50%; background: #EDF2F7; color: var(--dark);
            display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.2s;
        }
        .btn-view:hover { background: var(--dark); color: white; transform: rotate(-45deg); }

        @media (max-width: 768px) {
            .hero { padding-top: 100px; padding-bottom: 60px; min-height: auto; }
            .hero h1 { font-size: 36px; }
            .search-box { flex-direction: column; border-radius: 20px; gap: 0; padding: 20px; }
            .search-input-group { width: 100%; border-bottom: 1px solid #EDF2F7; }
            .search-input-group:last-of-type { border-bottom: none; }
            .divider-vertical { display: none; }
            .search-btn { width: 100%; margin-top: 15px; }
            .nav-links { display: none; }
        }
    </style>
</head>
<body>

    <nav class="nav">
        <div class="nav-left">
            <a href="index.php" class="brand-wrapper">
                <img src="assets/logo.png" alt="JEJ Logo" style="height: 50px; width: auto; margin-right: 10px; border-radius: 6px;">
                <span class="nav-brand">JEJ Surveying Services</span>
            </a>
        </div>
        
        <div class="nav-links desktop-only">
            <a href="index.php" class="active">Properties</a>
            <?php if(isset($_SESSION['user_id']) && $_SESSION['role']=='ADMIN'): ?>
                <a href="admin.php">Admin Panel</a>
            <?php endif; ?>
        </div>

        <div class="user-menu">
            <?php if(isset($_SESSION['user_id'])): ?>
                <div style="display:flex; align-items:center; gap:15px;">
                    <div class="user-details">
                        <span class="user-name"><?= htmlspecialchars($_SESSION['fullname']) ?></span>
                        <span class="user-role"><?= $_SESSION['role'] ?></span>
                    </div>
                    <div class="avatar-circle">
                        <?= strtoupper(substr($_SESSION['fullname'], 0, 1)) ?>
                    </div>
                    <a href="logout.php" style="color: #E53E3E; margin-left:5px; font-size:18px;" title="Logout">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </a>
                </div>
            <?php else: ?>
                <a href="login.php" style="font-weight: 700; color: var(--dark); text-decoration: none; margin-right: 20px;">Login</a>
                <a href="login.php?action=register" class="search-btn" style="padding: 10px 25px; font-size: 14px; text-decoration: none; border-radius: 30px;">Get Started</a>
            <?php endif; ?>
        </div>
    </nav>

    <header class="hero">
        <h1>Find Your Green Sanctuary</h1>
        <p>Discover sustainable lots and build your future home in nature.</p>
        
        <form class="search-box" method="GET" action="index.php">
            <div class="search-input-group">
                <i class="fa-solid fa-location-dot"></i>
                <input type="text" name="q" class="search-input" placeholder="Location, Phase, or Block..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
            </div>
            
            <span class="divider-vertical"></span>

            <div class="search-input-group" style="min-width: 150px;">
                <i class="fa-solid fa-filter"></i>
                <select name="status" class="search-input" style="appearance: none; cursor: pointer;">
                    <option value="ALL">All Status</option>
                    <option value="AVAILABLE" <?= (($_GET['status']??'')=='AVAILABLE')?'selected':'' ?>>Available Only</option>
                    <option value="RESERVED" <?= (($_GET['status']??'')=='RESERVED')?'selected':'' ?>>Reserved</option>
                </select>
            </div>

            <button type="submit" class="search-btn">Search <i class="fa-solid fa-arrow-right" style="margin-left: 8px;"></i></button>
        </form>
    </header>

    <div class="container" id="results">
        
        <?php if(!empty($_GET['q'])): ?>
            <h2 class="section-title">Search Results for "<?= htmlspecialchars($_GET['q']) ?>"</h2>
        <?php else: ?>
            <h2 class="section-title">Latest Opportunities</h2>
        <?php endif; ?>

        <div class="property-grid">
            <?php if($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): 
                    $loc_display = !empty($row['location']) ? $row['location'] : ($row['phase_name'] ?? 'Unknown Location');
                ?>
                <div class="prop-card">
                    <div class="prop-img-box">
                        <img src="<?= $row['lot_image'] ? 'uploads/'.$row['lot_image'] : 'assets/default_lot.jpg' ?>" class="prop-img">
                        <span class="prop-badge badge-<?= $row['status'] ?>">
                            <?= $row['status'] == 'AVAILABLE' ? 'For Sale' : $row['status'] ?>
                        </span>
                    </div>
                    
                    <div class="prop-info">
                        <div class="prop-loc">
                            <i class="fa-solid fa-map-pin" style="color: var(--primary);"></i> <?= htmlspecialchars($loc_display) ?>
                        </div>
                        <h3 class="prop-title">Block <?= $row['block_no'] ?>, Lot <?= $row['lot_no'] ?> <br>
                            <span style="font-weight: 500; font-size: 14px; color: #718096;"><?= $row['property_type'] ?></span>
                        </h3>
                        
                        <div class="prop-stats">
                            <div class="prop-stat"><i class="fa-solid fa-ruler-combined"></i> <?= number_format($row['area']) ?> m²</div>
                            <div class="prop-stat"><i class="fa-solid fa-tag"></i> ₱<?= number_format($row['price_per_sqm']) ?>/sqm</div>
                        </div>

                        <div class="prop-price">
                            <div>₱<?= number_format($row['total_price']) ?></div>
                            <a href="lot_details.php?id=<?= $row['id'] ?>" class="btn-view" title="View Details">
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 60px; color: #A0AEC0; background: #fff; border-radius: 20px; box-shadow: var(--shadow-soft);">
                    <i class="fa-solid fa-folder-open" style="font-size: 50px; margin-bottom: 20px; color: #CBD5E0;"></i>
                    <h3 style="color:#4A5568;">No properties found</h3>
                    <p>We couldn't find any lots matching your search.</p>
                    <a href="index.php" style="color: var(--primary); font-weight: 700; margin-top: 10px; display: inline-block;">Clear Filters</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer class="footer">
        <div style="margin-bottom: 25px;">
            <img src="assets/logo.png" alt="JEJ Logo" style="height: 70px; width: auto; border-radius: 8px; background: white; padding: 5px;">
        </div>
        <p><strong>JEJ Surveying Services</strong></p>
        <p style="opacity:0.6; margin-top:10px;">Professional surveying and blueprint solutions.</p>
        <div style="margin-top: 40px; font-size: 13px; opacity: 0.4;">
            &copy; <?= date('Y') ?> All Rights Reserved.
        </div>
    </footer>
    
    <?php if(!empty($_GET['q']) || !empty($_GET['status'])): ?>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            var element = document.getElementById("results");
            if (element) {
                element.scrollIntoView({ behavior: 'smooth' });
            }
        });
    </script>
    <?php endif; ?>

</body>
</html>