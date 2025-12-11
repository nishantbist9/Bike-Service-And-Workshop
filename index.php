<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nepal Bike Service & Workshop Locator</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        *{margin:0;padding:0;box-sizing:border-box;font-family:"Segoe UI", Tahoma, sans-serif;}

        :root{
            --primary:#ff3b3f;
            --blue:#003366;
            --light:#f2f2f2;
            --dark:#1a1a1a;
        }

        body{background:var(--light);}

        
        header{
            width:100%;
            background:rgba(0,0,0,0.7);
            padding:15px 0;
            position:fixed;
            top:0;
            z-index:100;
        }

        .container{
            width:90%;
            margin:auto;
            max-width:1200px;
            display:flex;
            justify-content:space-between;
            align-items:center;
        }

        .logo{
            display:flex;
            align-items:center;
            gap:10px;
        }

        .logo i{
            font-size:28px;
            color:var(--primary);
        }

        .logo h1{
            color:white;
            font-size:22px;
            font-weight:bold;
        }

        .nav a{
            margin-left:20px;
            text-decoration:none;
            color:white;
            font-size:16px;
            font-weight:500;
            transition: 0.3s;
        }

        .nav a:hover{color:var(--primary);}

        
        .hero{
            height:100vh;
            padding-top:140px;
            color:white;
            text-align:center;
            background:linear-gradient(rgba(0,0,0,0.6),rgba(0,0,0,0.6)),
            url('https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=1600');
            background-size:cover;
            background-position:center;
            background-repeat:no-repeat;
        }

        .hero h1{
            font-size:3rem;
            font-weight:800;
            margin-bottom:15px;
        }

        .hero p{
            font-size:1.2rem;
            max-width:700px;
            margin:auto;
            margin-bottom:30px;
            line-height:1.6;
        }

        .btn-primary{
            padding:12px 30px;
            background:var(--primary);
            color:white;
            border-radius:5px;
            font-size:18px;
            text-decoration:none;
            font-weight:600;
            transition:0.3s;
            display: inline-block;
        }
        .btn-primary:hover{background:#ff6163;transform: translateY(-2px);}

        
        .services{
            background:#f9f9f9;
            padding:70px 0;
        }

        .section-title{
            text-align:center;
            margin-bottom:40px;
            color:#333;
        }

        .section-title h2{
            font-size:32px;
            margin-bottom:10px;
            color: var(--blue);
        }

        .services-grid{
            width:90%;
            margin:auto;
            display:grid;
            gap:25px;
            grid-template-columns:repeat(auto-fit, minmax(250px, 1fr));
        }

        .service-box{
            padding:25px;
            background:white;
            border-radius:8px;
            text-align:center;
            box-shadow:0 4px 15px rgba(0,0,0,0.1);
        }

        .service-box i{
            font-size:40px;
            color:var(--primary);
            margin-bottom:10px;
        }

        .service-box h3{
            margin-bottom:10px;
            color:var(--blue);
        }

        .service-box p{margin-bottom:15px;font-size:14px;color:#666;}

        .card-animate{
            transition:0.3s;
        }

        .card-animate:hover{
            transform:translateY(-8px);
            box-shadow:0 10px 25px rgba(0,0,0,0.2);
        }

        .readMore{
            padding:8px 18px;
            border:none;
            background:var(--primary);
            color:white;
            border-radius:5px;
            cursor:pointer;
            font-size:14px;
            transition:0.3s;
        }
        .readMore:hover{background:#ff5a5e;}


        
        .modal{
            display:none;
            justify-content:center;
            align-items:center;
            position:fixed;
            top:0;left:0;
            width:100%;height:100%;
            background:rgba(0,0,0,0.6);
            z-index:999;
        }

        .modal-box{
            width:90%;
            max-width:450px;
            background:white;
            padding:25px;
            border-radius:10px;
            animation:fadeIn 0.3s ease;
        }

        @keyframes fadeIn{
            from{transform:scale(0.7);opacity:0;}
            to{transform:scale(1);opacity:1;}
        }

        .close-btn{
            float:right;
            font-size:24px;
            cursor:pointer;
            color: #999;
        }

        .close-btn:hover{color:red;}

        .modal-box h2{
            margin-bottom:10px;
            color:var(--blue);
        }

        .modal-box p{
            line-height:1.6;
            color:#333;
        }


        
        .locator{
            padding:80px 0;
            background:white;
        }

        .locator-container{
            width:90%;
            margin:auto;
            display:flex;
            gap:30px;
            flex-wrap:wrap;
        }

        .search-box{
            flex:1;
            min-width:300px;
            padding:25px;
            background:#f9f9f9;
            border-radius:8px;
            box-shadow:0 4px 15px rgba(0,0,0,0.1);
        }

        .search-box h3{
            margin-bottom:20px;
            color:var(--blue);
        }

        .form-group{margin-bottom:15px;}

        .form-group label{
            font-weight:600;
            margin-bottom:5px;
            display:block;
            color: #333;
        }

        .form-group select{
            width:100%;
            padding:10px;
            border-radius:6px;
            border:1px solid #ccc;
            font-size: 14px;
        }

        .map-box{
            flex:2;
            min-width:300px;
            height:400px;
            border-radius:8px;
            background:#e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #666;
            font-size: 18px;
        }

        .workshops-result{
            width: 90%;
            margin: 30px auto;
            display: none;
        }

        .workshop-card{
            background: white;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .workshop-info h4{
            color: var(--blue);
            margin-bottom: 5px;
        }

        .workshop-info p{
            color: #666;
            font-size: 14px;
            margin: 3px 0;
        }

        .workshop-rating{
            color: #ff9800;
        }

        
        footer{
            background:var(--blue);
            text-align:center;
            color:white;
            padding:40px 0;
        }
        footer p{opacity:0.8;}

        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2rem;
            }
            .hero p {
                font-size: 1rem;
            }
        }

    </style>
</head>

<body>

    
    <header>
        <div class="container">
            <div class="logo">
                <i class="fas fa-motorcycle"></i>
                <h1>Nepal Bike Service</h1>
            </div>

            <div class="nav">
                <a href="#services">Services</a>
                <a href="#locator">Find Workshop</a>
                <a href="#contact">Contact</a>
                <a href="login.php">Login</a>
                <a href="register.php" style="background:var(--primary);padding:8px 15px;border-radius:5px;">Register</a>
            </div>
        </div>
    </header>


    
    <section class="hero">
        <h1>Find Reliable Bike Service Workshops Near You</h1>
        <p>Nepal's most trusted bike service platform. Get trusted bike repair, servicing, emergency help, and workshop locations across Kathmandu, Pokhara, Lalitpur, and more.</p>

        <a href="#locator" class="btn-primary">Find Workshop Near You</a>
    </section>



    
    <section class="services" id="services">
        <div class="section-title">
            <h2>Our Services</h2>
            <p>Complete bike repair and maintenance solutions</p>
        </div>

        <div class="services-grid" id="servicesContainer"></div>
    </section>

    
    <div id="serviceModal" class="modal">
        <div class="modal-box">
            <span id="closeModal" class="close-btn">&times;</span>
            <h2 id="modalTitle"></h2>
            <p id="modalDesc"></p>
        </div>
    </div>


    
    <section class="locator" id="locator">
        <div class="section-title">
            <h2>Find Workshops Near You</h2>
            <p>Search your nearest bike repair center in Nepal</p>
        </div>

        <div class="locator-container">
            <div class="search-box">
                <h3><i class="fas fa-search"></i> Search Workshop</h3>

                <div class="form-group">
                    <label>City</label>
                    <select id="citySelect">
                        <option value="">All Cities</option>
                        <option>Kathmandu</option>
                        <option>Pokhara</option>
                        <option>Lalitpur</option>
                        <option>Bhaktapur</option>
                        <option>Butwal</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Service Type</label>
                    <select id="serviceSelect">
                        <option value="">All Services</option>
                        <option>General Service</option>
                        <option>Oil Change</option>
                        <option>Battery Check</option>
                        <option>Emergency Repair</option>
                        <option>Engine Overhaul</option>
                        <option>Safety Check</option>
                    </select>
                </div>

                <button class="btn-primary" onclick="searchWorkshops()" style="width:100%;border:none;cursor:pointer;">
                    <i class="fas fa-search"></i> Search Workshops
                </button>
            </div>

            <div class="map-box">
                <i class="fas fa-map-marked-alt" style="font-size:60px;color:#999;"></i>
            </div>
        </div>

        <div class="workshops-result" id="workshopsResult"></div>
    </section>



    
    <footer id="contact">
        <p>&copy; 2025 Nepal Bike Service. All Rights Reserved.</p>
        <p style="margin-top:10px;">📞 Contact: +977-01-4445566 | 📧 Email: info@nepalbikeservice.com</p>
    </footer>


    
<script>
    const services = [
        {
            icon:"fas fa-tools",
            title:"General Service",
            short:"Complete checkup & tuning",
            long:"Includes engine cleaning, chain lubrication, brake alignment, filter cleaning, tire inspection, and overall bike performance enhancement for optimal riding experience."
        },
        {
            icon:"fas fa-oil-can",
            title:"Oil Change",
            short:"Engine oil replacement",
            long:"We use quality synthetic and semi-synthetic oils for smooth engine performance, reduced heat, and extended engine life. Includes oil filter replacement."
        },
        {
            icon:"fas fa-battery-full",
            title:"Battery Check",
            short:"Battery health inspection",
            long:"Includes voltage testing, charging test, wiring check, and performance diagnostics to ensure long battery life and prevent unexpected breakdowns."
        },
        {
            icon:"fas fa-motorcycle",
            title:"Emergency Repair",
            short:"On-road breakdown support",
            long:"We provide immediate road-side help such as puncture fix, chain repair, minor mechanical adjustments, and fuel support. Available 24/7."
        },
        {
            icon:"fas fa-wrench",
            title:"Engine Overhaul",
            short:"Full engine rebuild",
            long:"Complete engine restoration including piston rings, valves, clutch plate, gearbox check, and combustion chamber cleaning for like-new performance."
        },
        {
            icon:"fas fa-helmet-safety",
            title:"Safety Check",
            short:"Complete safety inspection",
            long:"Includes brake pad inspection, suspension test, tire pressure check, headlight/indicator test, and horn functionality check for your safety."
        }
    ];

    const container = document.getElementById("servicesContainer");

    services.forEach(service=>{
        container.innerHTML+=`
        <div class="service-box card-animate">
            <i class="${service.icon}"></i>
            <h3>${service.title}</h3>
            <p>${service.short}</p>
            <button class="readMore" 
                    data-title="${service.title}" 
                    data-desc="${service.long}">Read More</button>
        </div>`;
    });


    const modal=document.getElementById("serviceModal");
    const modalTitle=document.getElementById("modalTitle");
    const modalDesc=document.getElementById("modalDesc");
    const closeModal=document.getElementById("closeModal");

    document.addEventListener("click",e=>{
        if(e.target.classList.contains("readMore")){
            modalTitle.innerText=e.target.dataset.title;
            modalDesc.innerText=e.target.dataset.desc;
            modal.style.display="flex";
        }
    });

    closeModal.onclick=()=>modal.style.display="none";
    window.onclick=e=>{if(e.target===modal)modal.style.display="none";}

    // Workshop search functionality
    function searchWorkshops() {
        const city = document.getElementById('citySelect').value;
        const serviceType = document.getElementById('serviceSelect').value;
        
        fetch(`search_workshops.php?city=${encodeURIComponent(city)}&service_type=${encodeURIComponent(serviceType)}`)
            .then(response => response.json())
            .then(data => {
                displayWorkshops(data);
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error searching workshops');
            });
    }

    function displayWorkshops(workshops) {
        const resultDiv = document.getElementById('workshopsResult');
        
        if (workshops.length === 0) {
            resultDiv.innerHTML = '<p style="text-align:center;color:#666;">No workshops found matching your criteria.</p>';
            resultDiv.style.display = 'block';
            return;
        }

        let html = '<h3 style="margin-bottom:20px;color:var(--blue);">Search Results (' + workshops.length + ' workshops found)</h3>';
        
        workshops.forEach(workshop => {
            html += `
                <div class="workshop-card">
                    <div class="workshop-info">
                        <h4>${workshop.name}</h4>
                        <p><i class="fas fa-map-marker-alt"></i> ${workshop.city}, ${workshop.address || 'Nepal'}</p>
                        <p><i class="fas fa-phone"></i> ${workshop.contact || 'N/A'}</p>
                        <p class="workshop-rating">
                            <i class="fas fa-star"></i> ${workshop.rating || '0.0'} / 5.0
                        </p>
                    </div>
                    <div>
                        <a href="workshop_details.php?id=${workshop.id}" class="btn-primary" style="font-size:14px;padding:8px 15px;">
                            View Details
                        </a>
                    </div>
                </div>
            `;
        });

        resultDiv.innerHTML = html;
        resultDiv.style.display = 'block';
        resultDiv.scrollIntoView({ behavior: 'smooth' });
    }
</script>

</body>
</html>