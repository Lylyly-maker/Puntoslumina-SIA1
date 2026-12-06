// api.js: matches YOUR PHP backend (auth.php, activities.php, point_claims.php).
// PHP uses a session cookie, so every request sends credentials: "include".
// During npm run dev, vite.config.js proxies "/api" to your XAMPP folder.
const API_URL = import.meta.env.VITE_API_URL || "/api";

async function request(path, options = {}) {
let res;
try {
res = await fetch(API_URL + path, {
credentials: "include",
headers: { "Content-Type": "application/json" },
...options,
});
} catch {
throw new Error("Cannot reach the server. Please try again later.");
}
const data = await res.json().catch(() => ({}));
if (!res.ok) {
// your PHP json_out() sends { error: "..." }
const err = new Error(data.error || "Something went wrong (" + res.status + ")");
err.status = res.status; // 401 not logged in, 403 wrong role
throw err;
}
return data;
}

export const api = {
// auth.php (login and me return the user object directly)
login: (student_id, password) =>
request("/auth.php?action=login", { method: "POST", body: JSON.stringify({ student_id, password }) }),
me: () => request("/auth.php?action=me"),
logout: () => request("/auth.php?action=logout", { method: "POST" }),

// activities.php (POST, PUT, DELETE are coordinator only)
getActivities: () => request("/activities.php"),
addActivity: (a) => request("/activities.php", { method: "POST", body: JSON.stringify(a) }),
updateActivity: (id, a) => request("/activities.php?id=" + id, { method: "PUT", body: JSON.stringify(a) }),
deleteActivity: (id) => request("/activities.php?id=" + id, { method: "DELETE" }),

// point_claims.php
getClaims: () => request("/point_claims.php"),
addClaim: (activity_id, file_path) =>
request("/point_claims.php", { method: "POST", body: JSON.stringify({ activity_id, file_path }) }),
reviewClaim: (id, status) =>
request("/point_claims.php?id=" + id, { method: "PUT", body: JSON.stringify({ status }) }),
deleteClaim: (id) => request("/point_claims.php?id=" + id, { method: "DELETE" }),
// KEY FEATURE: earned vs required. Student: no argument. Coordinator: pass users.id
getSummary: (studentUserId) =>
request("/point_claims.php?summary=1" + (studentUserId ? "&student_id=" + studentUserId : "")),

// proofs.php (file_path only, no real upload)
getProofs: () => request("/proofs.php"),
addProof: (claim_id, file_path) =>
request("/proofs.php", { method: "POST", body: JSON.stringify({ claim_id, file_path }) }),
updateProof: (id, file_path) =>
request("/proofs.php?id=" + id, { method: "PUT", body: JSON.stringify({ file_path }) }),
deleteProof: (id) => request("/proofs.php?id=" + id, { method: "DELETE" }),
};