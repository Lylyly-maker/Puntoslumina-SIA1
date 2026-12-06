import { useEffect, useState } from "react";
import { api } from "./api";
import Login from "./Login";
import Activities from "./Activities";
import PointClaims from "./PointClaims";
import "./App.css";

export default function App() {
const [user, setUser] = useState(null);
const [checking, setChecking] = useState(true); // waiting for the server's answer
const [page, setPage] = useState("activities");

// On refresh, ask PHP if the session is still alive (auth.php?action=me)
useEffect(() => {
api.me()
.then(setUser)
.catch(() => setUser(null))
.finally(() => setChecking(false));
}, []);

async function logout() {
try { await api.logout(); } catch { /* ignore */ }
setUser(null);
setPage("activities");
}

if (checking) return <p className="container">Loading...</p>;
if (!user) return <Login onLogin={setUser} />;

const isCoordinator = user.role === "coordinator";

return (
<div className="container">
<header>
<h1>PuntosLumina</h1>
<span>
{user.name} ({user.role}){" "}
<button className="secondary" onClick={logout}>Logout</button>
</span>
</header>

<nav>
<button className={page === "activities" ? "active" : ""} onClick={() => setPage("activities")}>Activities</button>
<button className={page === "claims" ? "active" : ""} onClick={() => setPage("claims")}>
{isCoordinator ? "Review claims" : "My points"}
</button>
</nav>

{page === "activities" ? <Activities user={user} /> : <PointClaims user={user} />}
</div>
);
}
