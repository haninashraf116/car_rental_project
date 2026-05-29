<footer class="bg-dark text-white pt-5 pb-4">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 mb-4">
                <h5 class="text-uppercase mb-4" style="color: #d9232a;">H&M CINA</h5>
                <p>Your premier destination for luxury and reliable car rentals. We offer the best vehicles at competitive prices.</p>
                <div class="mt-4">
                    <a href="#" class="text-white me-3"><i class="bi bi-facebook fs-4"></i></a>
                    <a href="#" class="text-white me-3"><i class="bi bi-twitter fs-4"></i></a>
                    <a href="#" class="text-white me-3"><i class="bi bi-instagram fs-4"></i></a>
                    <a href="#" class="text-white"><i class="bi bi-linkedin fs-4"></i></a>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-6 mb-4">
                <h5 class="text-uppercase mb-4">Quick Links</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="index.php" class="text-white text-decoration-none">Home</a></li>
                    <li class="mb-2"><a href="cars.php" class="text-white text-decoration-none">Cars</a></li>
                    <li class="mb-2"><a href="about.php" class="text-white text-decoration-none">About Us</a></li>
                    <li class="mb-2"><a href="contact.php" class="text-white text-decoration-none">Contact</a></li>
                </ul>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <h5 class="text-uppercase mb-4">Contact Info</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="bi bi-geo-alt-fill me-2" style="color: #d9232a;"></i> 123 Street, Cairo, Egypt</li>
                    <li class="mb-2"><i class="bi bi-telephone-fill me-2" style="color: #d9232a;"></i> +20 123 456 7890</li>
                    <li class="mb-2"><i class="bi bi-envelope-fill me-2" style="color: #d9232a;"></i> info@hmcina.com</li>
                </ul>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <h5 class="text-uppercase mb-4">Newsletter</h5>
                <p>Subscribe to our newsletter for special offers</p>
                <form class="mb-3">
                    <div class="input-group">
                        <input type="email" class="form-control" placeholder="Your Email">
                        <button class="btn btn-danger" type="submit">Subscribe</button>
                    </div>
                </form>
                <p class="small text-white">We'll never share your email</p>
            </div>
        </div>
        
        <hr class="my-4 bg-secondary">
        
        <div class="row">
            <div class="col-md-6 text-center text-md-start">
                <p class="mb-0">&copy; <?= date('Y') ?> <span class="text-danger">H&M CINA</span>. All rights reserved.</p>
            </div>
            <div class="col-md-6 text-center text-md-end">
                <a href="#" class="text-white text-decoration-none me-2">Privacy Policy</a>
                <a href="#" class="text-white text-decoration-none">Terms of Service</a>
            </div>
        </div>
    </div>
</footer>

<style>
    footer a {
        transition: all 0.3s ease;
    }
    footer a:hover {
        color: #d9232a !important;
        padding-left: 5px;
    }
    .input-group button {
        background-color: #d9232a;
        border-color: #d9232a;
    }
    footer {
    margin-top: auto;
    border-top: none !important;
    }

</style>