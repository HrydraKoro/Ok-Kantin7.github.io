import { db } from "./db.js";

const { data, error } = await db.from("users").select("*");

if (error) {
  console.error("Gagal:", error.message);
} else {
  console.log("Berhasil! Data:", data);
}