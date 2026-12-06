import { useEffect, useState } from "react";
import { api } from "./api";

// Student: claim points (with proof) and see earned vs required (KEY FEATURE).
// Coordinator: approve / reject / delete claims, and check any student's progress.
export default function PointClaims({ user }) {
const [claims, setClaims] = useState([]);
const [activities, setActivities] = useState([]);
const [summary, setSummary] = useState(null);
const [proofs, setProofs] = useState([]);
const [form, setForm] = useState({ activity_id: "", file_path: "" });
const [loading, setLoading] = useState(true);
const [error, setError] = useState("");
const isCoordinator = user.role === "coordinator";

async function loadSummary(studentUserId) {
try {
setSummary(await api.getSummary(studentUserId));
} catch (err) {
setError(err.message);
}
}

async function load() {
try {
setError("");
setClaims(await api.getClaims());
setProofs(await api.getProofs());
if (!isCoordinator) {
setActivities(await api.getActivities());
await loadSummary(); // student: own progress
}
} catch (err) {
setError(err.message);
} finally {
setLoading(false);
}
}

useEffect(() => { load(); }, []);

async function handleSubmit(e) {
e.preventDefault();
if (!form.activity_id || !form.file_path.trim()) {
setError("Choose an activity and enter your proof.");
return;
}
try {
setError("");
await api.addClaim(Number(form.activity_id), form.file_path.trim());
setForm({ activity_id: "", file_path: "" });
await load();
} catch (err) {
setError(err.message); // e.g. "You already claimed this activity"
}
}

async function review(id, status) {
try {
await api.reviewClaim(id, status);
await load();
} catch (err) {
setError(err.message);
}
}

async function remove(id) {
if (!window.confirm("Delete this claim?")) return;
try {
await api.deleteClaim(id);
await load();
} catch (err) {
setError(err.message);
}
}

// Student: replace the file path of a proof (only while the claim is pending)
async function editProof(p) {
const path = window.prompt("New proof file path:", p.file_path);
if (!path || !path.trim()) return;
try {
await api.updateProof(p.id, path.trim());
await load();
} catch (err) {
setError(err.message); // "The claim was already reviewed, so the proof is locked"
}
}

// Student: add one more proof to a claim
async function addProof(claimId) {
const path = window.prompt("Proof file path:");
if (!path || !path.trim()) return;
try {
await api.addProof(claimId, path.trim());
await load();
} catch (err) {
setError(err.message);
}
}

// Coordinator: delete a proof
async function removeProof(id) {
if (!window.confirm("Delete this proof?")) return;
try {
await api.deleteProof(id);
await load();
} catch (err) {
setError(err.message);
}
}

const percent = summary ? Math.min(100, Math.round((summary.earned_points / summary.required_points) * 100)) : 0;

return (
<div>
{error && <p className="error">{error}</p>}

{/* KEY FEATURE: earned vs required (student's own, or the coordinator's chosen student) */}
{summary && (
<div className="card">
<h2>{isCoordinator ? summary.name : "My progress"}</h2>
<div className="bar"><div className="fill" style={{ width: percent + "%" }} /></div>
<p>
{summary.earned_points} of {summary.required_points} points earned
{summary.requirement_met ? " (requirement met)" : " (" + summary.remaining + " to go)"}
</p>
</div>
)}

{!isCoordinator && (
<form className="card" onSubmit={handleSubmit}>
<h2>Claim points</h2>
<select value={form.activity_id} onChange={(e) => setForm({ ...form, activity_id: e.target.value })}>
<option value="">Choose an activity</option>
{activities.map((a) => (
<option key={a.id} value={a.id}>{a.title} ({a.points} pts)</option>
))}
</select>
<input placeholder="Proof (file path, e.g. uploads/certificate.jpg)" value={form.file_path} onChange={(e) => setForm({ ...form, file_path: e.target.value })} />
<button>Submit claim</button>
</form>
)}

<div className="card">
<h2>{isCoordinator ? "All claims" : "My claims"}</h2>
{loading ? <p>Loading...</p> : claims.length === 0 ? <p>No claims yet.</p> : (
<ul>
{claims.map((c) => (
<li key={c.id}>
<span>
{isCoordinator && <strong>{c.student_name} </strong>}
{c.activity_title} ({c.points} pts){" "}
<span className={"badge " + c.status}>{c.status}</span>
{proofs.filter((p) => p.claim_id === c.id).map((p) => (
<div key={p.id} className="proof">
Proof: {p.file_path}{" "}
{!isCoordinator && c.status === "pending" && (
<button className="secondary" onClick={() => editProof(p)}>Replace</button>
)}
{isCoordinator && (
<button className="danger" onClick={() => removeProof(p.id)}>Delete</button>
)}
</div>
))}
{!isCoordinator && (
<div className="proof">
<button className="secondary" onClick={() => addProof(c.id)}>Add another proof</button>
</div>
)}
</span>
{isCoordinator && (
<span>
{c.status === "pending" && (
<>
<button onClick={() => review(c.id, "approved")}>Approve</button>
<button className="danger" onClick={() => review(c.id, "rejected")}>Reject</button>
</>
)}
<button className="secondary" onClick={() => loadSummary(c.student_id)}>Progress</button>
<button className="danger" onClick={() => remove(c.id)}>Delete</button>
</span>
)}
</li>
))}
</ul>
)}
</div>
</div>
);
}
