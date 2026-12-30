const baseUrl = process.env.SMARTCHICKEN_API_URL?.replace(/\/$/, "");
const productId = Number(process.env.SMARTCHICKEN_STOCK_PRODUCT_ID);
const login = process.env.SMARTCHICKEN_ADMIN_LOGIN ?? "admin";
const password = process.env.SMARTCHICKEN_ADMIN_PASSWORD ?? "password123";

if (!baseUrl || !Number.isInteger(productId) || productId < 1) {
    throw new Error("Set SMARTCHICKEN_API_URL and SMARTCHICKEN_STOCK_PRODUCT_ID for the isolated MariaDB server.");
}

async function request(path, { method = "GET", token, body } = {}) {
    const response = await fetch(`${baseUrl}${path}`, {
        method,
        headers: {
            Accept: "application/json",
            ...(token ? { Authorization: `Bearer ${token}` } : {}),
            ...(body ? { "Content-Type": "application/json" } : {}),
        },
        ...(body ? { body: JSON.stringify(body) } : {}),
    });

    return { status: response.status, body: await response.json().catch(() => null) };
}

const loginResponse = await request("/auth/login", {
    method: "POST",
    body: { identifiant: login, password },
});

if (loginResponse.status !== 200 || !loginResponse.body?.token) {
    throw new Error(`Login failed with HTTP ${loginResponse.status}.`);
}

const token = loginResponse.body.token;
const productResponse = await request(`/produits/${productId}`);

if (productResponse.status !== 200 || !productResponse.body?.data) {
    throw new Error(`Product ${productId} was not found.`);
}

const productPrice = productResponse.body.data.prix_produit;
const orders = [];

for (let index = 0; index < 100; index += 1) {
    const response = await request("/commandes", {
        method: "POST",
        token,
        body: { lignes: [{ produit_id: productId, quantite: 1 }] },
    });

    if (response.status !== 201) {
        throw new Error(`Order creation ${index + 1} failed with HTTP ${response.status}.`);
    }

    orders.push(response.body.data.id);
}

const startedAt = performance.now();
const results = await Promise.all(orders.map((orderId) => request(`/commandes/${orderId}/statut`, {
    method: "PATCH",
    token,
    body: { statut_commande: "validee" },
})));
const validationMilliseconds = performance.now() - startedAt;
const accepted = results.filter((result) => result.status === 200).length;
const insufficientStock = results.filter((result) => result.status === 422).length;
const unexpected = results.filter((result) => ![200, 422].includes(result.status));
const finalProduct = await request(`/produits/${productId}`);
const stock = finalProduct.body?.data?.quantite_produit;

const report = {
    ordersCreated: orders.length,
    accepted,
    rejectedForInsufficientStock: insufficientStock,
    unexpectedStatuses: unexpected.map((result) => result.status),
    finalStock: stock,
    expectedPricePerOrder: productPrice,
    validationMilliseconds: Number(validationMilliseconds.toFixed(2)),
};

console.log(JSON.stringify(report, null, 2));

if (accepted !== 50 || insufficientStock !== 50 || unexpected.length !== 0 || stock !== 0) {
    process.exitCode = 1;
}
