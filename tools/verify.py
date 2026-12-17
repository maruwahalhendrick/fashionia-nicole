import http.cookiejar, os, re, sqlite3, subprocess, sys, tempfile, time, urllib.parse, urllib.request
from pathlib import Path

REPO = Path(__file__).resolve().parent.parent
TOOLS = Path(__file__).resolve().parent
W = Path(tempfile.mkdtemp(prefix="fz_verify_"))
DB = W / "db.sqlite"; SESS = W / "sess"; SESS.mkdir(exist_ok=True)

schema = """
CREATE TABLE addresses (address_id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, recipient_name TEXT, phone TEXT, full_address TEXT, city TEXT);
CREATE TABLE banners (banner_id INTEGER PRIMARY KEY AUTOINCREMENT, banner_title TEXT, banner_image TEXT, banner_link TEXT, start_date TEXT, end_date TEXT, status TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE carts (cart_id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, created_at TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE cart_items (cart_item_id INTEGER PRIMARY KEY AUTOINCREMENT, cart_id INT, product_id INT, quantity INT DEFAULT 1, selected_size TEXT, selected_color TEXT);
CREATE TABLE categories (category_id INTEGER PRIMARY KEY AUTOINCREMENT, category_name TEXT);
CREATE TABLE orders (order_id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, address_id INT, order_number TEXT UNIQUE, voucher_code TEXT, discount_amount REAL DEFAULT 0, total_amount REAL, order_status TEXT DEFAULT 'Pending', created_at TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE order_items (order_item_id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INT, product_id INT, product_name TEXT, quantity INT, price REAL, cost_price REAL DEFAULT 0, selected_size TEXT, selected_color TEXT);
CREATE TABLE payments (payment_id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INT, payment_method TEXT, payment_status TEXT DEFAULT 'Pending', payment_date TEXT);
CREATE TABLE products (product_id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INT, product_name TEXT, description TEXT, price REAL, cost_price REAL DEFAULT 0, stock INT DEFAULT 0, image TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE product_images (image_id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INT, image_name TEXT);
CREATE TABLE promotions (promotion_id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INT, promotion_name TEXT, description TEXT, discount_type TEXT, discount_value REAL, start_date TEXT, end_date TEXT, status TEXT DEFAULT 'active', created_at TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE product_variants (variant_id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INT, size TEXT, price REAL, UNIQUE(product_id,size));
CREATE TABLE product_colors (color_id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INT, color_name TEXT, UNIQUE(product_id,color_name));
CREATE TABLE users (user_id INTEGER PRIMARY KEY AUTOINCREMENT, full_name TEXT, email TEXT UNIQUE, password TEXT, phone TEXT, role TEXT DEFAULT 'customer', created_at TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE vouchers (voucher_id INTEGER PRIMARY KEY AUTOINCREMENT, voucher_code TEXT UNIQUE, description TEXT, discount_type TEXT, discount_value REAL, minimum_purchase REAL DEFAULT 0, start_date TEXT, end_date TEXT, usage_limit INT, status TEXT DEFAULT 'active', created_at TEXT DEFAULT CURRENT_TIMESTAMP);
"""
con = sqlite3.connect(DB); con.executescript(schema)
sql = (REPO / "database/db_sales_retail.sql").read_text()
for st in re.findall(r"(INSERT INTO `[^`]+` .*?;)", sql, flags=re.S):
    con.execute(st.replace("\\'", "''").replace("\\r\\n", "\n"))
h = subprocess.check_output(["php", "-r", 'echo password_hash("admin123", PASSWORD_DEFAULT);'], text=True)
con.execute("INSERT INTO users (full_name,email,password,phone,role) VALUES ('QA Admin','qa.admin@t.test',?,'0811','admin')", (h,))
con.commit(); con.close()

env = os.environ.copy(); env["FASHIONIA_SQLITE_DB"] = str(DB)
for k in ("http_proxy", "https_proxy", "HTTP_PROXY", "HTTPS_PROXY"): env.pop(k, None)
logf = open(W / "server.log", "w")
srv = subprocess.Popen(["php", "-n", "-d", "extension=ffi", "-d", "ffi.enable=true", "-d", "output_buffering=4096", "-d", f"session.save_path={SESS}",
                        "-d", f"auto_prepend_file={TOOLS/'shim.php'}", "-S", "127.0.0.1:18096", "-t", str(REPO)],
                       env=env, stdout=logf, stderr=subprocess.STDOUT)
time.sleep(1.2)
B = "http://127.0.0.1:18096"

class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None
def client():
    return urllib.request.build_opener(urllib.request.ProxyHandler({}), urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()), NR())
def req(o, p, d=None):
    b = urllib.parse.urlencode(d).encode() if d else None
    try:
        r = o.open(urllib.request.Request(B + p, data=b), timeout=8); return r.status, dict(r.headers), r.read().decode()
    except urllib.error.HTTPError as e:
        return e.code, dict(e.headers), e.read().decode()
def tok(h): return re.search(r'name="csrf_token"\s+value="([^"]+)"', h).group(1)
def q(s, a=()):
    c = sqlite3.connect(DB); c.row_factory = sqlite3.Row
    r = [dict(x) for x in c.execute(s, a)]; c.close(); return r

results = []
def check(name, cond):
    results.append((name, bool(cond))); print(("PASS " if cond else "FAIL ") + name)

try:
    guest = client()
    s, _, h = req(guest, "/")
    check("guest can view catalog", s == 200 and "Elegant Women Outfit" in h and "Semua Produk" in h)
    check("homepage shows crossed original price and discounted price", 'class="price-original"' in h and 'class="price-sale"' in h and "212.500" in h)
    _, _, h = req(guest, "/product_details.php?id=1")
    check("product detail has S-XL prices and color variants", 'name="selected_size"' in h and 'value="XL"' in h and 'data-original="280000"' in h and 'name="selected_color"' in h and 'value="Black"' in h)
    s, hd, _ = req(guest, "/checkout.php")
    check("guest checkout redirected to customer login", s == 302 and hd.get("Location") == "login.php")
    _, _, h = req(guest, "/product_details.php?id=1"); t = tok(h)
    s, hd, _ = req(guest, "/add_to_cart.php", {"csrf_token": t, "product_id": "1", "quantity": "1"})
    check("guest add-to-cart redirected to customer login", s == 302 and hd.get("Location") == "login.php")

    cu = client()
    _, _, h = req(cu, "/register.php"); t = tok(h)
    s, hd, _ = req(cu, "/register.php", {"csrf_token": t, "full_name": "QA Cust", "email": "qa.cust@t.test", "phone": "0812", "password": "secret123"})
    check("register customer redirects to login", s == 302 and hd.get("Location") == "login.php")
    s, _, h = req(cu, "/login.php")
    check("register success flash + email prefill on login", s == 200 and "Registrasi berhasil" in h and "qa.cust@t.test" in h)
    _, _, h = req(cu, "/login.php"); t = tok(h)
    s, hd, _ = req(cu, "/login.php", {"csrf_token": t, "email": "qa.cust@t.test", "password": "secret123"})
    check("login customer -> index.php", s == 302 and hd.get("Location") == "index.php")
    s, _, h = req(cu, "/?lang=en")
    check("language toggle EN catalog", s == 200 and "All Products" in h and "Semua Produk" not in h)
    s, _, h = req(cu, "/?lang=id")
    check("language toggle ID catalog", s == 200 and "Semua Produk" in h and "All Products" not in h)
    s, _, h = req(cu, "/index.php?search=Sneakers")
    check("search Sneakers", s == 200 and "Black High-Top Sneakers" in h and "Black Luxury Handbag" not in h)
    check("frontend logo svg served", req(cu, "/img/logo-fashionia.svg")[0] == 200)
    _, _, h = req(cu, "/product_details.php?id=1"); t = tok(h)
    s, hd, _ = req(cu, "/add_to_cart.php", {"csrf_token": t, "product_id": "1", "quantity": "1"})
    _, _, h = req(cu, "/cart.php")
    check("add to cart requires size and color", s == 302 and "Pilih ukuran dan warna" in h and "Elegant Women Outfit" not in h)
    for pid, qty in (("1", "2"), ("2", "3")):
        _, _, h = req(cu, f"/product_details.php?id={pid}"); t = tok(h)
        req(cu, "/add_to_cart.php", {"csrf_token": t, "product_id": pid, "quantity": qty, "selected_size": "S", "selected_color": "Black"})
    _, _, h = req(cu, "/cart.php"); t = tok(h)
    cart_ids = re.findall(r'name="cart_item_ids\[\]" value="(\d+)"', h)
    check("cart has checkbox per item for selecting checkout items", len(cart_ids) == 2 and 'form="checkout_form"' in h)
    check("cart shows selected variant and discounted price", "Ukuran: S" in h and "Warna: Black" in h and "212.500" in h)
    s, hd, _ = req(cu, "/checkout.php", [("csrf_token", t)] + [("cart_item_ids[]", i) for i in cart_ids])
    check("checkout with selected cart items opens checkout", s == 302 and hd.get("Location") == "checkout.php")
    _, _, h = req(cu, "/checkout.php"); t = tok(h)
    check("checkout has radio payment_method + voucher_code field",
          'type="radio"' in h and 'name="payment_method"' in h and 'name="voucher_code"' in h and 'name="csrf_token"' in h)
    order_ids = re.findall(r'name="cart_item_ids\[\]" value="(\d+)"', h)
    s, hd, _ = req(cu, "/place_order.php", [("csrf_token", t), ("recipient_name", "QA"), ("phone", "0812"),
                                            ("full_address", "Jl Uji"), ("city", "Sukabumi"),
                                            ("payment_method", "E-Wallet"), ("voucher_code", "welcome10")]
                   + [("cart_item_ids[]", i) for i in order_ids])
    check("place_order with WELCOME10 redirects to success", s == 302 and "order_success.php?order=" in hd.get("Location", ""))
    num = hd["Location"].split("order=")[1]
    check("stock product1 15->13", q("select stock from products where product_id=1")[0]["stock"] == 13)
    check("stock product2 15->12 (qty 3)", q("select stock from products where product_id=2")[0]["stock"] == 12)
    o = q("select * from orders where order_number=?", (num,))[0]
    check("promo price + voucher 10% = 87500 / total 787500", abs(o["discount_amount"] - 87500) < .01 and abs(o["total_amount"] - 787500) < .01)
    for p in (f"/order_success.php?order={num}", "/my_orders.php", f"/track_order.php?order={num}"):
        s, _, h = req(cu, p); check(f"customer page {p.split('?')[0]}", s == 200 and num in h)
    _, _, h = req(cu, f"/order_success.php?order={num}")
    check("e-wallet order shows mock QRIS QR payload", "data-qr-payload" in h and "FASHIONIA-QRIS" in h)

    # Partial checkout: only checked items are ordered, unchecked items stay in cart
    for pid in ("3", "4"):
        _, _, h = req(cu, f"/product_details.php?id={pid}"); t = tok(h)
        req(cu, "/add_to_cart.php", {"csrf_token": t, "product_id": pid, "quantity": "1", "selected_size": "S", "selected_color": "Black"})
    _, _, h = req(cu, "/cart.php"); t = tok(h)
    pick = q("select cart_item_id from cart_items ci join products p on ci.product_id=p.product_id where p.product_id=3")[0]["cart_item_id"]
    s, hd, _ = req(cu, "/checkout.php", [("csrf_token", t), ("cart_item_ids[]", str(pick))])
    _, _, h = req(cu, "/checkout.php"); t = tok(h)
    p3 = q("select product_name from products where product_id=3")[0]["product_name"]
    p4 = q("select product_name from products where product_id=4")[0]["product_name"]
    check("checkout shows only selected item", p3 in h and p4 not in h)
    s, hd, _ = req(cu, "/place_order.php", [("csrf_token", t), ("recipient_name", "QA"), ("phone", "0812"),
                                            ("full_address", "Jl Uji"), ("city", "Sukabumi"),
                                            ("payment_method", "COD"), ("voucher_code", "")]
                   + [("cart_item_ids[]", str(pick))])
    partial_loc = hd.get("Location", "")
    partial_num = partial_loc.split("order=")[1] if "order=" in partial_loc else ""
    left = q("select ci.product_id from cart_items ci join carts c on ci.cart_id=c.cart_id join users u on c.user_id=u.user_id where u.email='qa.cust@t.test'")
    check("partial checkout orders selected item only and keeps rest in cart",
          s == 302 and partial_num != "" and [r["product_id"] for r in left] == [4])
    ordered = q("select oi.product_id from order_items oi join orders o on oi.order_id=o.order_id where o.order_number=?", (partial_num,))
    check("partial order items match selection", [r["product_id"] for r in ordered] == [3])

    ad = client()
    _, _, h = req(ad, "/login.php"); t = tok(h)
    s, _, h = req(ad, "/login.php", {"csrf_token": t, "email": "qa.admin@t.test", "password": "admin123"})
    check("admin rejected on customer login page", s == 200 and "halaman login admin" in h)
    _, _, h = req(ad, "/admin/login.php"); t = tok(h)
    s, hd, _ = req(ad, "/admin/login.php", {"csrf_token": t, "email": "qa.admin@t.test", "password": "admin123"})
    check("admin login page -> dashboard", s == 302 and hd.get("Location") == "dashboard.php")
    cu_admin_try = client()
    _, _, h = req(cu_admin_try, "/admin/login.php"); t = tok(h)
    s, _, h = req(cu_admin_try, "/admin/login.php", {"csrf_token": t, "email": "qa.cust@t.test", "password": "secret123"})
    check("customer rejected on admin login page", s == 200 and "halaman login customer" in h)
    s, _, h = req(ad, "/admin/dashboard.php?lang=en")
    check("language toggle EN admin", s == 200 and "Recent Orders" in h and "Pesanan Terbaru" not in h)
    s, _, h = req(ad, "/admin/dashboard.php?lang=id")
    check("language toggle ID admin", s == 200 and "Pesanan Terbaru" in h)
    pages = ["dashboard", "products", "orders", "logistics", "inventory", "sales_profit", "marketing", "customers", "store_preview"]
    for p in pages:
        s, _, h = req(ad, f"/admin/{p}.php")
        bad = re.search(r"Fatal error|Parse error|Warning:|Notice:|Uncaught|Unknown column|no such column", h)
        check(f"admin/{p}.php renders", s == 200 and not bad)
    _, _, h = req(ad, "/admin/sales_profit.php?start_date=2026-12-01&end_date=2026-12-31")
    check("sales/profit exact figures (paid orders only: omzet+HPP+laba)", "3.747.500" in h)
    _, _, h = req(ad, "/admin/orders.php"); t = tok(h)
    check("orders view has details + csrf + order_status/payment_status fields", "order-details" in h and 'name="order_status"' in h and 'name="payment_status"' in h)
    req(ad, "/admin/orders.php", {"csrf_token": t, "order_id": str(o["order_id"]), "order_status": "Cancelled", "payment_status": "Failed"})
    check("cancel restores stock p1=15", q("select stock from products where product_id=1")[0]["stock"] == 15)
    check("cancel restores stock p2=15", q("select stock from products where product_id=2")[0]["stock"] == 15)
    _, _, h = req(ad, "/admin/inventory.php"); t = tok(h)
    req(ad, "/admin/update_stock.php", {"csrf_token": t, "product_id": "10", "stock": "-5"})
    check("negative stock rejected", q("select stock from products where product_id=10")[0]["stock"] == 5)
    _, _, h = req(ad, "/admin/products.php"); t = tok(h)
    check("products view has multipart form + csrf + cost_price", "multipart/form-data" in h and 'name="cost_price"' in h and 'name="csrf_token"' in h)
    check("products view has size price and color variant fields", 'name="variant_price[S]"' in h and 'name="variant_price[XL]"' in h and 'name="colors"' in h)
    _, _, h = req(ad, "/admin/marketing.php"); t = tok(h)
    check("marketing promotion form has product scope select", 'name="product_id"' in h and "Semua Produk" in h)
    req(ad, "/admin/marketing.php", {"csrf_token": t, "add_voucher": "1", "voucher_code": "QA20", "discount_type": "percentage", "discount_value": "20",
                                     "minimum_purchase": "1000", "start_date": "2026-12-01", "end_date": "2027-12-31", "description": "x"})
    check("voucher create via marketing", len(q("select * from vouchers where voucher_code='QA20'")) == 1)
    s, hd, _ = req(cu, "/admin/dashboard.php")
    check("customer blocked from admin", s == 302)
finally:
    srv.terminate(); logf.close()

log = (W / "server.log").read_text()
errs = [l for l in log.splitlines() if re.search(r"Fatal|Warning|Notice|Deprecated|Uncaught", l)]
check("zero PHP errors in server log", not errs)
for e in errs[:6]: print("   LOG:", e)
fails = [n for n, ok in results if not ok]
print(f"\nTOTAL {len(results)} checks, FAILED {len(fails)}")
sys.exit(1 if fails else 0)
