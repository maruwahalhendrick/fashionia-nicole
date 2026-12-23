import base64, http.cookiejar, os, re, shutil, sqlite3, subprocess, sys, tempfile, time, urllib.parse, urllib.request
from pathlib import Path

REPO = Path(__file__).resolve().parent.parent
TOOLS = Path(__file__).resolve().parent
W = Path(tempfile.mkdtemp(prefix="fz_verify_"))
DB = W / "db.sqlite"; SESS = W / "sess"; SESS.mkdir(exist_ok=True)

schema = """
CREATE TABLE addresses (address_id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, recipient_name TEXT, phone TEXT, full_address TEXT, city TEXT);
CREATE TABLE banners (banner_id INTEGER PRIMARY KEY AUTOINCREMENT, banner_title TEXT, banner_image TEXT, banner_link TEXT, start_date TEXT, end_date TEXT, status TEXT, created_at TEXT DEFAULT (datetime('now','localtime')));
CREATE TABLE carts (cart_id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, created_at TEXT DEFAULT (datetime('now','localtime')));
CREATE TABLE cart_items (cart_item_id INTEGER PRIMARY KEY AUTOINCREMENT, cart_id INT, product_id INT, quantity INT DEFAULT 1, selected_size TEXT, selected_color TEXT);
CREATE TABLE categories (category_id INTEGER PRIMARY KEY AUTOINCREMENT, category_name TEXT);
CREATE TABLE orders (order_id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, address_id INT, order_number TEXT UNIQUE, voucher_code TEXT, discount_amount REAL DEFAULT 0, shipping_method TEXT NOT NULL DEFAULT 'pickup', shipping_cost REAL DEFAULT 0, total_amount REAL, order_status TEXT DEFAULT 'Pending', tracking_number TEXT, courier TEXT, created_at TEXT DEFAULT (datetime('now','localtime')));
CREATE TABLE order_status_logs (log_id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INT, status TEXT, note TEXT, created_at TEXT DEFAULT (datetime('now','localtime')));
CREATE TABLE order_items (order_item_id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INT, product_id INT, product_name TEXT, quantity INT, price REAL, cost_price REAL DEFAULT 0, selected_size TEXT, selected_color TEXT);
CREATE TABLE payments (payment_id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INT, payment_method TEXT, payment_status TEXT DEFAULT 'Pending', payment_date TEXT, proof_image TEXT);
CREATE TABLE products (product_id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INT, product_name TEXT, description TEXT, price REAL, cost_price REAL DEFAULT 0, stock INT DEFAULT 0, image TEXT, created_at TEXT DEFAULT (datetime('now','localtime')));
CREATE TABLE product_images (image_id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INT, image_name TEXT);
CREATE TABLE promotions (promotion_id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INT, promotion_name TEXT, description TEXT, discount_type TEXT, discount_value REAL, start_date TEXT, end_date TEXT, status TEXT DEFAULT 'active', created_at TEXT DEFAULT (datetime('now','localtime')));
CREATE TABLE product_variants (variant_id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INT, size TEXT, price REAL, stock INT NOT NULL DEFAULT 0, UNIQUE(product_id,size));
CREATE TABLE product_colors (color_id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INT, color_name TEXT, UNIQUE(product_id,color_name));
CREATE TABLE product_color_images (color_image_id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INT, color_name TEXT, image_name TEXT, sort_order INT DEFAULT 1);
CREATE TABLE users (user_id INTEGER PRIMARY KEY AUTOINCREMENT, full_name TEXT, email TEXT UNIQUE, password TEXT, phone TEXT, role TEXT DEFAULT 'customer', created_at TEXT DEFAULT (datetime('now','localtime')));
CREATE TABLE vouchers (voucher_id INTEGER PRIMARY KEY AUTOINCREMENT, voucher_code TEXT UNIQUE, description TEXT, discount_type TEXT, discount_value REAL, minimum_purchase REAL DEFAULT 0, start_date TEXT, end_date TEXT, usage_limit INT, status TEXT DEFAULT 'active', created_at TEXT DEFAULT (datetime('now','localtime')));
CREATE TABLE wishlists (wishlist_id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, product_id INT, created_at TEXT DEFAULT (datetime('now','localtime')), UNIQUE(user_id, product_id));
CREATE TABLE product_reviews (review_id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INT, user_id INT, rating INT, fit_score TEXT DEFAULT 'true', comment TEXT, created_at TEXT DEFAULT (datetime('now','localtime')), UNIQUE(user_id, product_id));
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
def post_file(o, p, fields, file_tuple):
    boundary = "----fzqa" + str(time.time_ns())
    parts = []
    for k, v in fields:
        parts.append((f"--{boundary}\r\nContent-Disposition: form-data; name=\"{k}\"\r\n\r\n{v}\r\n").encode())
    name, filename, content, mime = file_tuple
    parts.append((f"--{boundary}\r\nContent-Disposition: form-data; name=\"{name}\"; filename=\"{filename}\"\r\nContent-Type: {mime}\r\n\r\n").encode() + content + b"\r\n")
    parts.append(f"--{boundary}--\r\n".encode())
    body = b"".join(parts)
    try:
        r = o.open(urllib.request.Request(B + p, data=body, headers={"Content-Type": f"multipart/form-data; boundary={boundary}"}), timeout=8)
        return r.status, dict(r.headers), r.read().decode()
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
    check("guest can view catalog in default English", s == 200 and "Satin Wrap Set" in h and "All Products" in h and "Semua Produk" not in h)
    check("homepage uses single category nav without duplicate category-tabs", 'class="gender-nav"' in h and 'class="category-tabs"' not in h)
    check("guest catalog hides wishlist button until login", 'data-wishlist-toggle' not in h and 'data-wishlist-user' not in h)
    _, _, hcat1 = req(guest, "/?category=1")
    check("homepage shows crossed original price and discounted price", 'class="price-original"' in h and 'class="price-sale"' in h and "212.500" in hcat1)
    check("catalog includes 20 new products and homepage previews 4 per category", "Floral Midi Dress" in hcat1 and "Classic Baseball Cap" in h and h.count('class="card product-card"') == 20)
    low = q("select product_name from products order by price asc, product_id desc limit 1")[0]["product_name"]
    high = q("select product_name from products order by price desc, product_id desc limit 1")[0]["product_name"]
    _, _, hs = req(guest, "/?sort=price_asc")
    check("catalog sort price_asc orders low to high", hs.find(low) != -1 and hs.find(high) != -1 and hs.find(low) < hs.find(high))
    _, _, hf = req(guest, "/?min_price=300000&max_price=350000")
    check("catalog price filter keeps in-range products only", "Structured Tote Bag" in hf and "Classic Baseball Cap" not in hf and "Suede Ankle Boots" not in hf)
    _, _, hc = req(guest, "/?category=1&search=Women&sort=price_asc")
    check("catalog filter form keeps category and search", 'name="category" value="1"' in hc and 'name="search" value="Women"' in hc and "Elegant Women Outfit" in hc)
    _, _, hg = req(guest, "/product_details.php?id=16")
    check("product detail gallery has thumbnails and prev/next", "data-gallery-thumb" in hg and "data-gallery-prev" in hg and "data-gallery-next" in hg and "prod_women_dress_alt.jpg" in hg)
    _, _, h = req(guest, "/product_details.php?id=34")
    check("accessory detail uses One Size variant", 'value="One Size"' in h and 'value="S"' not in h)
    _, _, h = req(guest, "/product_details.php?id=33")
    check("bag detail uses Medium variant", 'value="Medium"' in h and 'value="S"' not in h)
    _, _, h = req(guest, "/product_details.php?id=27")
    check("shoes detail uses EU sizes 38-42", 'value="38"' in h and 'value="42"' in h and 'value="XL"' not in h)
    _, _, h = req(guest, "/product_details.php?id=1")
    check("product detail has S-XL prices and color variants", 'name="selected_size"' in h and 'value="XL"' in h and 'data-original="280000"' in h and 'name="selected_color"' in h and 'value="Black"' in h)
    check("guest PDP hides wishlist button until login", 'data-wishlist-toggle' not in h and 'data-wishlist-user' not in h)
    check("PDP color radios carry per-color gallery images", 'data-color-images=' in h and 'women1_black.jpg' in h and 'women1_alt.jpeg' in h and 'women1_navy.jpg' in h)
    check("product detail exposes per-size stock and qty max", 'data-stock="6"' in h and 'data-stock="3"' in h and 'max="6"' in h and 'is-out-of-stock' not in h)
    c = sqlite3.connect(DB)
    for sz, st in (("S", 0), ("M", 3), ("L", 4), ("XL", 5)):
        c.execute("update product_variants set stock=? where product_id=17 and size=?", (st, sz))
    c.commit(); c.close()
    _, _, h17 = req(guest, "/product_details.php?id=17")
    check("PDP disables out-of-stock size and selects first in-stock size",
          re.search(r'value="S"[^>]*\bdisabled\b', h17) is not None and 'is-out-of-stock' in h17
          and re.search(r'value="M"[^>]*\bchecked\b', h17) is not None and 'max="3"' in h17)
    s, hd, _ = req(guest, "/checkout.php")
    check("guest checkout redirected to customer login", s == 302 and hd.get("Location") == "login.php")
    _, _, h = req(guest, "/product_details.php?id=1"); t = tok(h)
    s, hd, _ = req(guest, "/add_to_cart.php", {"csrf_token": t, "product_id": "1", "quantity": "1"})
    check("guest add-to-cart redirected to customer login", s == 302 and hd.get("Location") == "login.php")
    s_gw, hd_gw, _ = req(guest, "/wishlist.php")
    check("guest wishlist page redirected to customer login", s_gw == 302 and hd_gw.get("Location") == "login.php")
    s_gtw, hd_gtw, _ = req(guest, "/toggle_wishlist.php", {"csrf_token": t, "product_id": "1"})
    check("guest wishlist toggle redirected to customer login", s_gtw == 302 and hd_gtw.get("Location") == "login.php")

    cu = client()
    _, _, h = req(cu, "/register.php"); t = tok(h)
    s, hd, _ = req(cu, "/register.php", {"csrf_token": t, "full_name": "QA Cust", "email": "qa.cust@t.test", "phone": "081234567890", "password": "secret123"})
    check("register customer redirects to login", s == 302 and hd.get("Location") == "login.php")
    s, _, h = req(cu, "/login.php")
    check("register success flash + email prefill on login", s == 200 and "Registration successful" in h and "qa.cust@t.test" in h)
    _, _, h = req(cu, "/login.php"); t = tok(h)
    s, hd, _ = req(cu, "/login.php", {"csrf_token": t, "email": "qa.cust@t.test", "password": "secret123"})
    check("login customer -> index.php", s == 302 and hd.get("Location") == "index.php")
    s, _, h = req(cu, "/?lang=id")
    check("language toggle ID catalog", s == 200 and "Semua Produk" in h and "All Products" not in h)
    s, _, h = req(cu, "/?lang=en")
    check("language toggle EN catalog", s == 200 and "All Products" in h and "Semua Produk" not in h)
    s, _, h = req(cu, "/index.php?search=Sneakers")
    check("search Sneakers", s == 200 and "Black High-Top Sneakers" in h and "Black Luxury Handbag" not in h)
    check("frontend logo svg served", req(cu, "/img/logo-fashionia.svg")[0] == 200)
    _, _, hh = req(cu, "/")
    check("catalog has filter drawer + size/color filter fields", 'data-filter-drawer' in hh and 'name="size"' in hh and 'name="color"' in hh and 'data-filter-open' in hh)
    check("catalog cards have swatches + wishlist toggle + single badge", 'class="product-swatch"' in hh and 'data-wishlist-toggle' in hh and 'product-flag' in hh and 'badge-low' not in hh)
    _, _, hg1 = req(cu, "/?gender=men")
    men_name = q("select p.product_name from products p join categories c on p.category_id=c.category_id where c.category_name='Men' limit 1")[0]["product_name"]
    check("gender nav filters Men category", men_name in hg1 and "Elegant Women Outfit" not in hg1)
    _, _, hsize = req(cu, "/?size=One%20Size")
    acc_name = q("select product_name from products where product_id=34")[0]["product_name"]
    check("catalog size filter keeps matching products only", acc_name in hsize and "Elegant Women Outfit" not in hsize)
    _, _, hcolor = req(cu, "/?color=Black")
    other_name = q("select p.product_name from products p where not exists (select 1 from product_colors pc where pc.product_id=p.product_id and pc.color_name='Black') limit 1")[0]["product_name"]
    check("catalog color filter keeps matching products only", "Elegant Women Outfit" in hcolor and other_name not in hcolor)
    _, _, hpd = req(cu, "/product_details.php?id=1")
    women_names = [r["product_name"] for r in q("select product_name from products where category_id=1 and product_id<>1")]
    check("product detail has size guide, wishlist, WA share, copy link, lightbox, fit score", 'data-size-guide-dialog' in hpd and 'data-wishlist-toggle' in hpd and 'data-wa-link' in hpd and 'data-copy-link' in hpd and 'data-lightbox-dialog' in hpd and 'data-fit-score-box' in hpd)
    check("product detail shows similar products", "Similar Products" in hpd and any(n in hpd for n in women_names))
    tw = tok(hpd)
    s_w1, _, _ = req(cu, "/toggle_wishlist.php", {"csrf_token": tw, "product_id": "1", "redirect": "wishlist.php"})
    s_wp, _, hwp = req(cu, "/wishlist.php")
    check("customer can save product to DB wishlist and view on wishlist.php", s_w1 == 302 and s_wp == 200 and "Elegant Women Outfit" in hwp and len(q("select * from wishlists where product_id=1")) == 1)
    _, _, hpd_w = req(cu, "/product_details.php?id=1")
    check("saved wishlist product renders active state on PDP", 'aria-pressed="true"' in hpd_w)
    req(cu, "/toggle_wishlist.php", {"csrf_token": tw, "product_id": "1", "redirect": "wishlist.php"})
    _, _, hwp2 = req(cu, "/wishlist.php")
    check("customer can remove product from DB wishlist", "Elegant Women Outfit" not in hwp2 and len(q("select * from wishlists where product_id=1")) == 0)
    _, _, h = req(cu, "/product_details.php?id=1"); t = tok(h)
    s, hd, _ = req(cu, "/add_to_cart.php", {"csrf_token": t, "product_id": "1", "quantity": "1"})
    _, _, h = req(cu, "/cart.php")
    check("add to cart requires size and color", s == 302 and "Please choose an available size and color first." in h and "Elegant Women Outfit" not in h)
    for pid, qty in (("1", "2"), ("2", "3")):
        _, _, h = req(cu, f"/product_details.php?id={pid}"); t = tok(h)
        req(cu, "/add_to_cart.php", {"csrf_token": t, "product_id": pid, "quantity": qty, "selected_size": "S", "selected_color": "Black"})
    _, _, h = req(cu, "/cart.php"); t = tok(h)
    cart_ids = re.findall(r'name="cart_item_ids\[\]" value="(\d+)"', h)
    check("cart has checkbox per item for selecting checkout items", len(cart_ids) == 2 and 'form="checkout_form"' in h)
    check("cart checkboxes are checked by default", 'data-cart-select-all checked' in h and re.search(r'form="checkout_form"\s+checked', h) is not None)
    check("cart shows selected variant and discounted price", "Size: S" in h and "Color: Black" in h and "212.500" in h)
    check("cart shows color-matched product thumbnail", 'class="cart-thumb"' in h and "img/women1_black.jpg" in h)
    s, hd, _ = req(cu, "/checkout.php", [("csrf_token", t)] + [("cart_item_ids[]", i) for i in cart_ids])
    check("checkout with selected cart items opens checkout", s == 302 and hd.get("Location") == "checkout.php")
    _, _, h = req(cu, "/checkout.php"); t = tok(h)
    check("checkout has radio payment_method + voucher_code field",
          'type="radio"' in h and 'name="payment_method"' in h and 'name="voucher_code"' in h and 'name="csrf_token"' in h)
    check("checkout shows color-matched product thumbnail", 'class="cart-thumb"' in h and "img/women1_black.jpg" in h)
    order_ids = re.findall(r'name="cart_item_ids\[\]" value="(\d+)"', h)
    s, hd, _ = req(cu, "/place_order.php", [("csrf_token", t), ("recipient_name", "QA"), ("phone", "081234567890"),
                                            ("full_address", "Jl Uji"), ("city", "Sukabumi"),
                                            ("payment_method", "E-Wallet"), ("voucher_code", "welcome10")]
                   + [("cart_item_ids[]", i) for i in order_ids])
    check("place_order with WELCOME10 redirects to success", s == 302 and "order_success.php?order=" in hd.get("Location", ""))
    num = hd["Location"].split("order=")[1]
    check("stock product1 15->13", q("select stock from products where product_id=1")[0]["stock"] == 13)
    check("stock product2 15->12 (qty 3)", q("select stock from products where product_id=2")[0]["stock"] == 12)
    check("variant stock p1 S 6->4 and p2 S 6->3",
          q("select stock from product_variants where product_id=1 and size='S'")[0]["stock"] == 4
          and q("select stock from product_variants where product_id=2 and size='S'")[0]["stock"] == 3)
    _, _, h = req(cu, "/?category=1")
    sold1 = q("select coalesce(sum(oi.quantity),0) as c from order_items oi join orders o on oi.order_id=o.order_id where oi.product_id=1 and o.order_status <> 'Cancelled'")[0]["c"]
    sold2 = q("select coalesce(sum(oi.quantity),0) as c from order_items oi join orders o on oi.order_id=o.order_id where oi.product_id=2 and o.order_status <> 'Cancelled'")[0]["c"]
    check("catalog shows sold count from non-cancelled orders", f"{sold1} sold" in h and f"{sold2} sold" in h)
    _, _, hrev_pdp = req(cu, "/product_details.php?id=1"); trev = tok(hrev_pdp)
    s_rev, _, _ = req(cu, "/submit_review.php", {"csrf_token": trev, "product_id": "1", "rating": "5", "fit_score": "true", "comment": "Great QA fit and fabric"})
    _, _, hrev_after = req(cu, "/product_details.php?id=1")
    s_rev_pg, _, hrev_pg = req(cu, "/reviews.php")
    check("verified buyer can submit review with fit score and view on reviews.php", s_rev == 302 and "Great QA fit and fabric" in hrev_after and s_rev_pg == 200 and "Great QA fit and fabric" in hrev_pg)
    s_rev_unp, _, _ = req(cu, "/submit_review.php", {"csrf_token": trev, "product_id": "16", "rating": "5", "fit_score": "true", "comment": "Never bought"})
    check("unpurchased product review is rejected", s_rev_unp == 302 and len(q("select * from product_reviews where product_id=16 and comment='Never bought'")) == 0)
    o = q("select * from orders where order_number=?", (num,))[0]
    check("promo price + voucher 10% = 87500 / total 787500", abs(o["discount_amount"] - 87500) < .01 and abs(o["total_amount"] - 787500) < .01)
    for p in (f"/order_success.php?order={num}", "/my_orders.php", f"/track_order.php?order={num}"):
        s, _, h = req(cu, p); check(f"customer page {p.split('?')[0]}", s == 200 and num in h)
    _, _, h = req(cu, f"/order_success.php?order={num}")
    pay_init = q("select payment_status, payment_date from payments where order_id=?", (o["order_id"],))
    check("e-wallet order starts Pending until admin verifies", pay_init and pay_init[0]["payment_status"] == "Pending" and not pay_init[0]["payment_date"])
    check("e-wallet order shows mock QRIS QR payload and validity countdown", "data-qr-payload" in h and "FASHIONIA-QRIS" in h and "data-payment-countdown" in h)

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
    orders_before = len(q("select * from orders"))
    s_bad, hd_bad, _ = req(cu, "/place_order.php", [("csrf_token", t), ("recipient_name", "QA"), ("phone", "081234567890"),
                                                   ("full_address", "Jl Uji"), ("city", "Sukabumi"),
                                                   ("payment_method", "COD"), ("voucher_code", "INVALIDVOUCHER"),
                                                   ("cart_item_ids[]", str(pick))])
    check("invalid voucher rejected inside transaction without creating order",
          s_bad == 302 and hd_bad.get("Location") == "checkout.php" and len(q("select * from orders")) == orders_before)
    _, _, h = req(cu, "/checkout.php"); t = tok(h)
    s, hd, _ = req(cu, "/place_order.php", [("csrf_token", t), ("recipient_name", "QA"), ("phone", "081234567890"),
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

    # Second order with static shipping (COD, stays Pending) for tracking/admin tests
    pick4 = q("select cart_item_id from cart_items ci join products p on ci.product_id=p.product_id where p.product_id=4")[0]["cart_item_id"]
    _, _, h = req(cu, "/cart.php"); t = tok(h)
    req(cu, "/checkout.php", {"csrf_token": t, "cart_item_ids[]": str(pick4)})
    _, _, h = req(cu, "/checkout.php"); t = tok(h)
    check("checkout shows static shipping options", 'name="shipping_method"' in h and 'value="jne_reg"' in h)
    s_ship, hd_ship, _ = req(cu, "/place_order.php", [("csrf_token", t), ("recipient_name", "QA"), ("phone", "081234567890"),
                                                       ("full_address", "Jl Uji"), ("city", "Sukabumi"), ("payment_method", "COD"),
                                                       ("shipping_method", "jne_reg"), ("voucher_code", ""), ("cart_item_ids[]", str(pick4))])
    ship_num = hd_ship.get("Location", "").split("order=")[1] if "order=" in hd_ship.get("Location", "") else ""
    ship_row = q("select o.order_id, o.shipping_method, o.shipping_cost, o.total_amount, o.discount_amount, (select coalesce(sum(quantity*price),0) from order_items where order_id=o.order_id) as items_sum from orders o where o.order_number=?", (ship_num,))
    check("place_order applies static shipping cost to total", s_ship == 302 and ship_num != "" and ship_row and ship_row[0]["shipping_method"] == "jne_reg" and abs(ship_row[0]["shipping_cost"] - 15000) < .01 and abs(ship_row[0]["total_amount"] - (ship_row[0]["items_sum"] - ship_row[0]["discount_amount"] + 15000)) < .01)
    ship_oid = ship_row[0]["order_id"] if ship_row else 0
    check("order creation logs initial Pending status", len(q("select * from order_status_logs where order_id=? and status='Pending'", (ship_oid,))) == 1)
    _, _, hg_guest = req(guest, f"/track_order.php?order={ship_num}&phone=081234567890")
    check("guest tracking works with order number + phone", ship_num in hg_guest and "Status History" in hg_guest)
    _, _, hg_bad = req(guest, f"/track_order.php?order={ship_num}&phone=089999999999")
    check("guest tracking rejects wrong phone", "was not found" in hg_bad and "Status History" not in hg_bad)
    _, _, hproof = req(cu, f"/order_success.php?order={num}")
    check("order success shows optional payment proof upload", "upload_payment_proof.php" in hproof and 'enctype="multipart/form-data"' in hproof)
    tproof = tok(hproof)
    png_1x1 = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Z1X0AAAAASUVORK5CYII=")
    s_up, hd_up, _ = post_file(cu, "/upload_payment_proof.php", [("csrf_token", tproof), ("order_number", num)], ("proof", "proof.png", png_1x1, "image/png"))
    proof_row = q("select proof_image, payment_status from payments where order_id=?", (o["order_id"],))
    check("payment proof upload stores file and keeps Pending status", s_up == 302 and proof_row and proof_row[0]["proof_image"] and proof_row[0]["payment_status"] == "Pending" and (REPO / "uploads/proofs" / proof_row[0]["proof_image"]).is_file())
    if proof_row and proof_row[0]["proof_image"]:
        proof_path = REPO / "uploads/proofs" / proof_row[0]["proof_image"]
        if proof_path.is_file(): proof_path.unlink()

    _, _, h = req(cu, "/product_details.php?id=34"); t = tok(h)
    s, hd, _ = req(cu, "/add_to_cart.php", {"csrf_token": t, "product_id": "34", "quantity": "1", "selected_size": "One Size", "selected_color": "Silver"})
    _, _, h = req(cu, "/cart.php")
    check("add to cart accepts free size label One Size", s == 302 and "Size: One Size" in h)

    _, _, hb = req(cu, "/?sort=best_seller")
    p1n = q("select product_name from products where product_id=1")[0]["product_name"]
    p2n = q("select product_name from products where product_id=2")[0]["product_name"]
    check("catalog sort best_seller orders by sold count", hb.find(p2n) != -1 and hb.find(p1n) != -1 and hb.find(p2n) < hb.find(p1n))

    for size, qty in (("S", "4"), ("M", "3")):
        _, _, h = req(cu, "/product_details.php?id=1"); t = tok(h)
        req(cu, "/add_to_cart.php", {"csrf_token": t, "product_id": "1", "quantity": qty, "selected_size": size, "selected_color": "Black"})
    _, _, h = req(cu, "/cart.php"); t = tok(h)
    mid = q("select ci.cart_item_id from cart_items ci join carts c on ci.cart_id=c.cart_id join users u on c.user_id=u.user_id where u.email='qa.cust@t.test' and ci.product_id=1 and ci.selected_size='M' order by ci.cart_item_id desc limit 1")[0]["cart_item_id"]
    s, hd, _ = req(cu, "/update_cart.php", {"csrf_token": t, "cart_item_id": str(mid), "quantity": "4"})
    check("update_cart rejects quantity above selected size stock",
          s == 302 and hd.get("Location") == "cart.php?error=stock" and q("select quantity from cart_items where cart_item_id=?", (mid,))[0]["quantity"] == 3)
    _, _, h = req(cu, "/product_details.php?id=1"); t = tok(h)
    s, hd, _ = req(cu, "/add_to_cart.php", {"csrf_token": t, "product_id": "1", "quantity": "1", "selected_size": "S", "selected_color": "Black"})
    s_qty = q("select coalesce(sum(quantity),0) as c from cart_items ci join carts c on ci.cart_id=c.cart_id join users u on c.user_id=u.user_id where u.email='qa.cust@t.test' and ci.product_id=1 and ci.selected_size='S'")[0]["c"]
    check("add_to_cart checks stock per selected size only", s == 302 and s_qty == 4 and hd.get("Location") == "product_details.php?id=1")

    ad = client()
    _, _, h = req(ad, "/login.php"); t = tok(h)
    s, _, h = req(ad, "/login.php", {"csrf_token": t, "email": "qa.admin@t.test", "password": "admin123"})
    check("admin rejected on customer login page", s == 200 and "Admin accounts must sign in through the admin login page." in h)
    _, _, h = req(ad, "/admin/login.php"); t = tok(h)
    s, hd, _ = req(ad, "/admin/login.php", {"csrf_token": t, "email": "qa.admin@t.test", "password": "admin123"})
    check("admin login page -> dashboard", s == 302 and hd.get("Location") == "dashboard.php")
    cu_admin_try = client()
    _, _, h = req(cu_admin_try, "/admin/login.php"); t = tok(h)
    s, _, h = req(cu_admin_try, "/admin/login.php", {"csrf_token": t, "email": "qa.cust@t.test", "password": "secret123"})
    check("customer rejected on admin login page", s == 200 and "Customer accounts must sign in through the customer login page." in h)
    s, _, h = req(ad, "/admin/dashboard.php")
    check("admin dashboard default English", s == 200 and "Recent Orders" in h and "Pesanan Terbaru" not in h)
    s, _, h = req(ad, "/admin/dashboard.php?lang=id")
    check("language toggle ID admin", s == 200 and "Pesanan Terbaru" in h and "Recent Orders" not in h)
    s, _, h = req(ad, "/admin/dashboard.php?lang=en")
    check("language toggle EN admin", s == 200 and "Recent Orders" in h and "Pesanan Terbaru" not in h)
    pages = ["dashboard", "products", "orders", "logistics", "inventory", "sales_profit", "marketing", "customers", "store_preview"]
    for p in pages:
        s, _, h = req(ad, f"/admin/{p}.php")
        bad = re.search(r"Fatal error|Parse error|Warning:|Notice:|Uncaught|Unknown column|no such column", h)
        check(f"admin/{p}.php renders", s == 200 and not bad)
    _, _, h_pre = req(ad, "/admin/sales_profit.php?start_date=2026-12-01&end_date=2026-12-31")
    check("unverified e-wallet order excluded from sales/profit before admin approval", "3.747.500" not in h_pre)
    _, _, h = req(ad, "/admin/orders.php"); t = tok(h)
    req(ad, "/admin/orders.php", {"csrf_token": t, "order_id": str(o["order_id"]), "order_status": "Processing", "payment_status": "Paid"})
    _, _, h_sp = req(ad, "/admin/sales_profit.php?start_date=2026-12-01&end_date=2026-12-31")
    check("sales/profit exact figures after admin marks order Paid", "3.747.500" in h_sp)
    check("orders view has details + csrf + order_status/payment_status fields", "order-details" in h and 'name="order_status"' in h and 'name="payment_status"' in h)
    req(ad, "/admin/orders.php", {"csrf_token": t, "order_id": str(ship_oid), "order_status": "Processing", "payment_status": "Pending", "courier": "JNE", "tracking_number": "JNEQA123"})
    ship_upd = q("select order_status, courier, tracking_number from orders where order_id=?", (ship_oid,))
    check("admin saves courier + tracking number", ship_upd and ship_upd[0]["tracking_number"] == "JNEQA123" and ship_upd[0]["courier"] == "JNE")
    check("admin order status change adds log", len(q("select * from order_status_logs where order_id=? and status='Processing'", (ship_oid,))) == 1)
    _, _, hg_trk = req(guest, f"/track_order.php?order={ship_num}&phone=081234567890")
    check("tracking page shows resi + status timeline", "JNEQA123" in hg_trk and "Processing" in hg_trk and "Status History" in hg_trk)
    req(ad, "/admin/orders.php", {"csrf_token": t, "order_id": str(o["order_id"]), "order_status": "Cancelled", "payment_status": "Failed"})
    check("cancel restores stock p1=15", q("select stock from products where product_id=1")[0]["stock"] == 15)
    check("cancel restores stock p2=15", q("select stock from products where product_id=2")[0]["stock"] == 15)
    check("cancel restores variant stock p1 S=6 and p2 S=6",
          q("select stock from product_variants where product_id=1 and size='S'")[0]["stock"] == 6
          and q("select stock from product_variants where product_id=2 and size='S'")[0]["stock"] == 6)
    _, _, h = req(ad, "/admin/products.php?edit=10"); t = tok(h)
    req(ad, "/admin/update_stock.php", {"csrf_token": t, "product_id": "10", "stock": "-5"})
    check("negative stock rejected", q("select stock from products where product_id=10")[0]["stock"] == 5)
    s, hd, _ = req(ad, "/admin/update_stock.php", {"csrf_token": t, "product_id": "10", "stock": "99"})
    inv_after = q("select stock from products where product_id=10")[0]["stock"]
    _, _, hinv = req(ad, "/admin/inventory.php")
    check("direct stock update blocked for variant product",
          s == 302 and inv_after == 5 and "This product has size variants" in hinv and "products.php?edit=10" in hinv)
    c = sqlite3.connect(DB)
    cur = c.execute("insert into products (category_id, product_name, description, price, cost_price, stock, image) values (1, 'QA No Variant', 'x', 100000, 50000, 2, '')")
    no_var_id = cur.lastrowid; c.commit(); c.close()
    _, _, h = req(ad, "/admin/inventory.php"); t2 = tok(h)
    s, hd, _ = req(ad, "/admin/update_stock.php", {"csrf_token": t2, "product_id": str(no_var_id), "stock": "7"})
    check("quick stock update still works for product without variants",
          s == 302 and q("select stock from products where product_id=?", (no_var_id,))[0]["stock"] == 7)
    _, _, h = req(ad, "/admin/products.php"); t = tok(h)
    check("products view has multipart form + csrf + cost_price", "multipart/form-data" in h and 'name="cost_price"' in h and 'name="csrf_token"' in h)
    check("products view has size price, size stock, and color variant fields",
          'name="variant_price[S]"' in h and 'name="variant_price[XL]"' in h and 'name="variant_stock[S]"' in h and 'name="variant_stock[XL]"' in h and 'name="colors"' in h)
    s, hd, _ = req(ad, "/admin/products.php", {"csrf_token": t, "action": "create", "category_id": "1", "product_name": "QA Variant Product", "description": "x", "price": "200000", "cost_price": "100000", "stock": "0", "variant_price[S]": "200000", "variant_price[M]": "210000", "variant_stock[S]": "2", "variant_stock[M]": "5", "colors": "Black"})
    qa_prod = q("select product_id, stock from products where product_name='QA Variant Product'")
    qa_vars = q("select size, stock from product_variants where product_id=?", (qa_prod[0]["product_id"],)) if qa_prod else []
    check("admin create saves variant_stock and computes total stock",
          s == 302 and bool(qa_prod) and qa_prod[0]["stock"] == 7 and {r["size"]: r["stock"] for r in qa_vars} == {"S": 2, "M": 5})
    _, _, h = req(ad, "/admin/products.php?edit=16"); t = tok(h)
    check("admin edit shows gallery upload multiple + delete per photo",
          'name="gallery_images[]"' in h and "multiple" in h and "delete_gallery_image" in h and "prod_women_dress_alt.jpg" in h)
    _, _, h = req(ad, "/admin/products.php?edit=34")
    check("admin edit keeps free size label One Size", 'name="variant_price[One Size]"' in h and 'name="variant_price[S]"' not in h and 'name="variant_stock[One Size]"' in h and 'value="12"' in h)
    p16 = q("select * from products where product_id=16")[0]
    v16 = q("select size, price from product_variants where product_id=16 order by variant_id")
    _, _, h = req(ad, "/admin/products.php?edit=16"); t16 = tok(h)
    upd = [("csrf_token", t16), ("action", "update"), ("product_id", "16"), ("category_id", str(p16["category_id"])),
           ("product_name", p16["product_name"]), ("description", p16["description"] or ""),
           ("price", str(p16["price"])), ("cost_price", str(p16["cost_price"])), ("stock", str(p16["stock"])), ("colors", "Cream, Navy, Dusty Pink")]
    for row in v16:
        upd.append((f"variant_price[{row['size']}]", str(row["price"])))
    upd += [("variant_stock[S]", "9"), ("variant_stock[L]", "4"), ("variant_stock[XL]", "4")]
    s, hd, _ = req(ad, "/admin/products.php", upd)
    st16 = {r["size"]: r["stock"] for r in q("select size, stock from product_variants where product_id=16")}
    check("admin update saves variant_stock and keeps old stock when omitted",
          s == 302 and st16 == {"S": 9, "M": 4, "L": 4, "XL": 4} and q("select stock from products where product_id=16")[0]["stock"] == 21)
    _, _, h = req(ad, "/admin/products.php?edit=16"); t16 = tok(h)
    bad = [("csrf_token", t16)] + [(k, ("-1" if k == "variant_stock[S]" else v)) for k, v in upd[1:]]
    s, hd, _ = req(ad, "/admin/products.php", bad)
    check("admin update rejects negative variant stock",
          s == 302 and hd.get("Location") == "products.php?edit=16" and q("select stock from product_variants where product_id=16 and size='S'")[0]["stock"] == 9)
    tmp_img = REPO / "img" / "qa_temp_gallery.jpg"
    shutil.copy(REPO / "img" / "prod_women_dress.jpg", tmp_img)
    c = sqlite3.connect(DB)
    cur = c.execute("insert into product_images (product_id, image_name) values (16, 'qa_temp_gallery.jpg')")
    tmp_id = cur.lastrowid
    c.commit(); c.close()
    _, _, h = req(ad, "/admin/products.php?edit=16"); t = tok(h)
    s, hd, _ = req(ad, "/admin/products.php", {"csrf_token": t, "action": "delete_gallery_image", "product_id": "16", "image_id": str(tmp_id)})
    _, _, he1 = req(ad, "/admin/products.php?edit=1"); t_ci = tok(he1)
    s_ciu, _, _ = post_file(ad, "/admin/products.php", [("csrf_token", t_ci), ("action", "upload_color_images"), ("product_id", "1"), ("color_name", "Navy")], ("color_images[]", "navy_extra.png", png_1x1, "image/png"))
    ci_rows = q("select color_image_id, image_name from product_color_images where product_id=1 and color_name='Navy' order by color_image_id desc limit 1")
    ci_added_id = ci_rows[0]["color_image_id"] if ci_rows else 0
    ci_added_name = ci_rows[0]["image_name"] if ci_rows else ""
    _, _, hp1_after = req(guest, "/product_details.php?id=1")
    check("admin uploads per-color image and PDP reflects it", s_ciu == 302 and ci_added_id > 0 and ci_added_name in hp1_after and (REPO / "img" / ci_added_name).is_file())
    s_cid, _, _ = req(ad, "/admin/products.php", {"csrf_token": t_ci, "action": "delete_color_image", "product_id": "1", "color_image_id": str(ci_added_id)})
    check("admin deletes per-color image and cleans up file", s_cid == 302 and len(q("select * from product_color_images where color_image_id=?", (ci_added_id,))) == 0 and not (REPO / "img" / ci_added_name).is_file())
    check("delete_gallery_image removes row and file",
          s == 302 and len(q("select * from product_images where image_id=?", (tmp_id,))) == 0 and not tmp_img.exists())
    if tmp_img.exists():
        tmp_img.unlink()
    _, _, h = req(ad, "/admin/marketing.php"); t = tok(h)
    check("marketing promotion form has product scope select", 'name="product_id"' in h and "All Products" in h)
    req(ad, "/admin/marketing.php", {"csrf_token": t, "add_voucher": "1", "voucher_code": "QA20", "discount_type": "percentage", "discount_value": "20",
                                     "minimum_purchase": "1000", "start_date": "2026-12-01", "end_date": "2027-12-31", "description": "x"})
    check("voucher create via marketing", len(q("select * from vouchers where voucher_code='QA20'")) == 1)
    s, hd, _ = req(cu, "/admin/dashboard.php")
    qa_rev = q("select review_id from product_reviews where comment='Great QA fit and fabric'")
    _, _, har = req(ad, "/admin/reviews.php"); tar = tok(har)
    s_adr, _, _ = req(ad, "/admin/reviews.php", {"csrf_token": tar, "action": "delete", "review_id": str(qa_rev[0]["review_id"])}) if qa_rev else (0, {}, "")
    check("admin can moderate and delete customer review", s_adr == 302 and len(q("select * from product_reviews where comment='Great QA fit and fabric'")) == 0)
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
