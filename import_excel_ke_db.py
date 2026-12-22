import pandas as pd
import mysql.connector
import numpy as np
import os

print("1. Menghubungkan ke database MySQL...")
try:
    db = mysql.connector.connect(
        host="localhost",
        user="root",        
        password="bayu123#",        
        database="db_prediksi_penjualan"
    )
    cursor = db.cursor()
    print("Berhasil terhubung ke database!")
except mysql.connector.Error as err:
    print(f"Error Database: {err}")
    exit()

print("2. Membaca file Excel...")
file_excel = 'Data_Training_Natasya__1_.xlsx' 
sheet_name = 'Data Penjualan (2)'

df = pd.read_excel(file_excel, sheet_name=sheet_name)

# Bersihkan tabel lama terlebih dahulu agar tidak ada duplikasi data yang gagal
cursor.execute("TRUNCATE TABLE data_penjualan")
db.commit()

print(f"Ditemukan {len(df)} baris data. Mulai memasukkan ke database...")

sql = """INSERT INTO data_penjualan 
        (tgl_order, tahun, bulan, customer_id, customer_name, pic_name, 
        alamat, po_number, item_group, item, material, customize, 
        ukuran, qty_order, price, total_price) 
        VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)"""

berhasil = 0
for index, row in df.iterrows():
    try:
        # Fungsi pembantu untuk mengubah NaN / NaT menjadi None (NULL di SQL)
        def clean_val(val):
            if pd.isna(val):
                return None
            return val

        tgl = row['Tgl Order'].strftime('%Y-%m-%d') if not pd.isna(row['Tgl Order']) else None
        
        val = (
            tgl, 
            clean_val(row['Year']), 
            clean_val(row['Month']), 
            clean_val(row['Customer ID']), 
            clean_val(row['Customer Name']), 
            clean_val(row['PIC Name']), 
            clean_val(row['Alamat']), 
            clean_val(row['PO Number']), 
            clean_val(row['Item Group']), 
            clean_val(row['Item']), 
            clean_val(row['Material']), 
            clean_val(row['Customize']), 
            clean_val(row['Ukuran']), 
            clean_val(row['Qty Order']), 
            clean_val(row['Price']), 
            clean_val(row['Total Price'])
        )
        
        cursor.execute(sql, val)
        berhasil += 1
    except Exception as e:
        print(f"Error pada baris {index + 1}: {e}")

db.commit()
print(f"\nSelesai! Berhasil memasukkan {berhasil} dari {len(df)} baris ke tabel 'data_penjualan'.")

cursor.close()
db.close()