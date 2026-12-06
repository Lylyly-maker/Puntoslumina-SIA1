import { useState } from "react";
import { api } from "./api";

// Demo accounts: must exist in database.sql with these passwords.
const DEMO = [
{ role: "coordinator", student_id: "COORD-001", password: "password123" },
{ role: "student", student_id: "2023-0001", password: "password123" },
];

export default function Login({ onLogin }) {
const [studentId, setStudentId] = useState("");
const [password, setPassword] = useState("");
const [error, setError] = useState("");
const [loading, setLoading] = useState(false);

async function handleSubmit(e) {
e.preventDefault();
setError("");
if (!studentId.trim() || !password) {
setError("Enter your student ID and password.");
return;
}
setLoading(true);
try {
const user = await api.login(studentId.trim(), password);
onLogin(user); // { id, student_id, name, role }
} catch (err) {
setError(err.message); // "Wrong student ID or password"
} finally {
setLoading(false);
}
}

return (
<div className="card login">
<h1>PuntosLumina</h1>
<p>Sign in to track your co-curricular points.</p>
<form onSubmit={handleSubmit}>
<input placeholder="Student ID" value={studentId} onChange={(e) => setStudentId(e.target.value)} />
<input type="password" placeholder="Password" value={password} onChange={(e) => setPassword(e.target.value)} />
{error && <p className="error">{error}</p>}
<button disabled={loading}>{loading ? "Signing in..." : "Sign in"}</button>
</form>
<div className="demo">
<strong>Demo accounts</strong>
{DEMO.map((d) => (
<p key={d.role}>{d.role}: {d.student_id} / {d.password}</p>
))}
</div>
</div>
);
}
