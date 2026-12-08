# Seeds the roastery's catalogue, its delivery zone and a few orders on a site: content, which
# Loopress never syncs (it ships the `origin` taxonomy, the ACF fields, the hooks and the settings,
# not the products or the orders). What a shop would do with an import, through the REST API.
# Idempotent: a category, origin, product, zone or order that already exists is left as it is.
#   python3 content/seed.py https://shop.local admin "<application password>" [ca-file]
import base64, json, mimetypes, ssl, sys, urllib.parse, urllib.request
from pathlib import Path

url, user, password = sys.argv[1:4]
context = ssl.create_default_context(cafile=sys.argv[4]) if len(sys.argv) > 4 else None
here = Path(__file__).parent
data = json.loads((here / "products.json").read_text())
auth = "Basic " + base64.b64encode(f"{user}:{password}".encode()).decode()
ACF_KEYS = {"kind": "field_cup_kind", "producer": "field_cup_producer", "region": "field_cup_region",
            "tasting_notes": "field_cup_notes", "process": "field_cup_process", "roast": "field_cup_roast",
            "altitude": "field_cup_altitude", "steep_temperature": "field_cup_temperature",
            "steep_time": "field_cup_time", "brew_note": "field_cup_brew"}


def call(path, method="GET", body=None, headers=None):
    if body is not None and not isinstance(body, bytes):
        body = json.dumps(body).encode()
    request = urllib.request.Request(f"{url}/wp-json/{path}", data=body, method=method,
                                     headers={"Authorization": auth, "Content-Type": "application/json", **(headers or {})})
    return json.load(urllib.request.urlopen(request, context=context))


def term(path, item):
    found = call(f"{path}?slug={item['slug']}")
    return found[0]["id"] if found else call(path, "POST", item)["id"]


categories = {c["slug"]: term("wc/v3/products/categories", c) for c in data["categories"]}
origins = {o["slug"]: term("wp/v2/origin", o) for o in data["origins"]}

# Delivery: one UK zone. Shipping zones live in WooCommerce's own tables, not in options.
if not any(z["name"] == "United Kingdom" for z in call("wc/v3/shipping/zones")):
    zone = call("wc/v3/shipping/zones", "POST", {"name": "United Kingdom"})["id"]
    call(f"wc/v3/shipping/zones/{zone}/locations", "PUT", [{"code": "GB", "type": "country"}])
    # WooCommerce ignores `settings` when it creates a method: create it, then update it.
    for method_id, settings in [
            ("flat_rate", {"title": "Royal Mail Tracked 48", "cost": "3.95"}),
            ("free_shipping", {"title": "Free delivery over £35", "requires": "min_amount", "min_amount": "35"}),
            ("local_pickup", {"title": "Collect from North Street", "cost": "0"})]:
        method = call(f"wc/v3/shipping/zones/{zone}/methods", "POST", {"method_id": method_id})
        call(f"wc/v3/shipping/zones/{zone}/methods/{method['instance_id']}", "PUT", {"settings": settings})
    print("created: shipping zone")

ids = {}
for order, product in enumerate(data["products"], start=1):
    found = call(f"wc/v3/products?slug={product['slug']}&status=any")
    if found:
        ids[product["slug"]] = found[0]["id"]
        print(f"exists: {product['slug']}")
        continue
    image = here / product["image"]
    media = call("wp/v2/media", "POST", image.read_bytes(), {
        "Content-Type": mimetypes.guess_type(image.name)[0] or "image/jpeg",
        "Content-Disposition": f'attachment; filename="{image.name}"'})
    call(f"wp/v2/media/{media['id']}", "POST", {"alt_text": product["alt"]})
    meta = [{"key": k, "value": v} for k, v in product["acf"].items()]
    meta += [{"key": f"_{k}", "value": ACF_KEYS[k]} for k in product["acf"]]
    created = call("wc/v3/products", "POST", {
        "slug": product["slug"], "name": product["name"], "type": "simple", "status": "publish",
        "regular_price": product["price"], "weight": product["weight"], "menu_order": order,
        "short_description": product["short"],
        "description": "".join(f"<p>{p}</p>" for p in product["description"].split("\n\n")),
        "categories": [{"id": categories[product["category"]]}], "images": [{"id": media["id"]}],
        "manage_stock": True, "stock_quantity": 40, "meta_data": meta,
    })
    call(f"wp/v2/product/{created['id']}", "POST", {"origin": [origins[o] for o in product["origin"]]})
    ids[product["slug"]] = created["id"]
    print(f"created: {product['slug']}")

titles = {"flat_rate": ("Royal Mail Tracked 48", "3.95"), "free_shipping": ("Free delivery over £35", "0"),
          "local_pickup": ("Collect from North Street", "0")}
for order in data["orders"]:
    if call(f"wc/v3/orders?search={urllib.parse.quote(order['email'])}&status=any"):
        print(f"exists: order for {order['email']}")
        continue
    address = {"first_name": order["first"], "last_name": order["last"], "address_1": order["address"],
               "city": order["city"], "postcode": order["postcode"], "country": "GB"}
    title, total = titles[order["shipping"]]
    call("wc/v3/orders", "POST", {
        "status": order["status"], "set_paid": order["status"] != "on-hold",
        "payment_method": "cheque", "payment_method_title": "Pay when you collect",
        "billing": {**address, "email": order["email"]}, "shipping": address,
        "line_items": [{"product_id": ids[slug], "quantity": qty} for slug, qty in order["items"]],
        "shipping_lines": [{"method_id": order["shipping"], "method_title": title, "total": total}],
        "meta_data": [{"key": "_wc_other/wrenfield/grind", "value": order["grind"]}],
    })
    print(f"created: order for {order['email']}")
