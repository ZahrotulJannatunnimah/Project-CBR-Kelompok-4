# Sistem Klasifikasi Konsumsi Alkohol Siswa
## Kelompok 4 — Mata Kuliah Case-Based Reasoning

---

## Cara Menjalankan

1. **Copy folder ini ke `htdocs` XAMPP:**
   ```
   C:\xampp\htdocs\Project-CBR-Kelompok-4\
   ```

2. **Letakkan file dataset:**
   ```
   data/student-mat.csv
   ```
   Download dari: https://www.kaggle.com/datasets/uciml/student-alcohol-consumption

3. **Jalankan XAMPP** → Start Apache

4. **Buka browser:**
   ```
   http://localhost/Project-CBR-Kelompok-4/
   ```

---

## Struktur Folder

```
Project-CBR-Kelompok-4/
├── index.php          ← Halaman utama (form + hasil klasifikasi)
├── tree.php           ← Visualisasi Decision Tree interaktif
├── about.php          ← Bobot atribut & metodologi
├── logic/
│   ├── weights.php    ← Bobot Information Gain
│   ├── data_loader.php← Load CSV dataset (395 kasus)
│   ├── cbr.php        ← Algoritma CBR Weight Similarity
│   └── dt.php         ← Rules Decision Tree C4.5
├── assets/
│   ├── style.css      ← Custom styling (dark theme)
│   └── tree.js        ← D3.js interactive tree
└── data/
    └── student-mat.csv ← Dataset (taruh di sini)
```

---

## Algoritma

- **Decision Tree C4.5:** Entropy + Information Gain, Root = Goout (Gain=0.1127)
- **CBR Weight Similarity:** Bobot dari Gain Node 1, K=5, voting mayoritas
- **Label:** Normal (skor≤2.0) | Waspada (2.1–3.4) | Bahaya (≥3.5)
- **Formula skor:** (Dalc × 0.6) + (Walc × 0.4)
