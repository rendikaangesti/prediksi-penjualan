import os
import random
import numpy as np
import tensorflow as tf

# =========================================================
# KUNCI STABILITAS (RANDOM SEED)
# Agar hasil training dan evaluasi konsisten setiap di-run
# =========================================================
seed_value = 42
os.environ['PYTHONHASHSEED'] = str(seed_value)
random.seed(seed_value)
np.random.seed(seed_value)
tf.random.set_seed(seed_value)
# =========================================================

import pandas as pd
import mysql.connector
from sklearn.preprocessing import MinMaxScaler
from tensorflow.keras.models import Sequential
from tensorflow.keras.layers import LSTM, Dense
from sklearn.metrics import mean_absolute_error, mean_squared_error
import json

log_file_path = os.path.join(os.path.dirname(__file__), 'error.log')

def get_db_connection():
    """Create a MySQL connection using environment variables with local fallbacks."""
    kwargs = {
        "host": os.environ.get("DB_HOST", "localhost"),
        "port": int(os.environ.get("DB_PORT", "3306")),
        "user": os.environ.get("DB_USER", "root"),
        "password": os.environ.get("DB_PASS", ""),
        "database": os.environ.get("DB_NAME", "db_prediksi_penjualan"),
    }
    ssl_enabled = os.environ.get("DB_SSL", "").lower() in ("1", "true", "yes")
    ssl_ca = os.environ.get("DB_SSL_CA", "")
    if ssl_enabled or ssl_ca:
        ca_path = ssl_ca if ssl_ca else "/etc/ssl/certs/ca-certificates.crt"
        if os.path.exists(ca_path):
            kwargs["ssl_ca"] = ca_path
            kwargs["ssl_verify_cert"] = True
    return mysql.connector.connect(**kwargs)

try:
    db = get_db_connection()
    
    query = "SELECT tgl_order, total_price FROM data_penjualan WHERE tgl_order IS NOT NULL AND total_price IS NOT NULL"
    df = pd.read_sql(query, db)
    db.close()

    if df.empty:
        raise ValueError("Tabel 'data_penjualan' di database masih kosong.")

    # Menghapus data duplikat dari database
    df = df.drop_duplicates()

    df['tgl_order'] = pd.to_datetime(df['tgl_order'])
    
    # MENGGUNAKAN 'ME' UNTUK BULAN AKHIR DI PANDAS TERBARU
    try:
        df_monthly = df.resample('ME', on='tgl_order')['total_price'].sum().reset_index()
    except Exception:
        df_monthly = df.resample('M', on='tgl_order')['total_price'].sum().reset_index()
        
    df_monthly.set_index('tgl_order', inplace=True)
    
    # PERBAIKAN: Buang bulan terakhir karena data belum selesai/lengkap
    df_monthly = df_monthly.iloc[:-1]
    
    if len(df_monthly) < 6:
        raise ValueError("Data historis bulanan terlalu sedikit setelah pembersihan.")

    df_monthly['Month'] = df_monthly.index.month

    scaler_price = MinMaxScaler(feature_range=(0, 1))
    scaled_price = scaler_price.fit_transform(df_monthly['total_price'].values.reshape(-1, 1))
    
    scaler_time = MinMaxScaler(feature_range=(0, 1))
    scaled_time = scaler_time.fit_transform(df_monthly[['Month']])
    
    combined_data = np.hstack((scaled_price, scaled_time))

    seq_length = min(3, len(combined_data) - 1)
    X, y = [], []
    for i in range(seq_length, len(combined_data)):
        X.append(combined_data[i-seq_length:i, :])
        y.append(scaled_price[i, 0])
        
    X, y = np.array(X), np.array(y)

    split_idx = int(len(X) * 0.8)
    if split_idx == 0: split_idx = 1
        
    X_train, X_test = X[:split_idx], X[split_idx:]
    y_train, y_test = y[:split_idx], y[split_idx:]

    # Model Evaluasi
    model_eval = Sequential([
        LSTM(32, return_sequences=False, input_shape=(X.shape[1], X.shape[2])),
        Dense(16, activation='relu'),
        Dense(1)
    ])
    model_eval.compile(optimizer='adam', loss='mae')
    model_eval.fit(X_train, y_train, epochs=100, batch_size=4, verbose=0)

    if len(X_test) > 0:
        predictions_test = model_eval.predict(X_test, verbose=0)
        pred_inv = scaler_price.inverse_transform(predictions_test)
        y_test_inv = scaler_price.inverse_transform(y_test.reshape(-1, 1))

        mae = float(mean_absolute_error(y_test_inv, pred_inv))
        rmse = float(np.sqrt(mean_squared_error(y_test_inv, pred_inv)))
        
        y_act_flat = y_test_inv.flatten()
        pred_flat = pred_inv.flatten()
        valid_idx = y_act_flat > 0
        mape = float(np.mean(np.abs((y_act_flat[valid_idx] - pred_flat[valid_idx]) / y_act_flat[valid_idx])) * 100) if np.sum(valid_idx) > 0 else 0.0

        try:
            db2 = get_db_connection()
            cursor = db2.cursor()
            cursor.execute("""
                CREATE TABLE IF NOT EXISTS hasil_training (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    tgl_data DATE,
                    aktual DOUBLE,
                    prediksi DOUBLE,
                    is_test TINYINT(1)
                )
            """)
            cursor.execute("DELETE FROM hasil_training")
            
            test_dates = df_monthly.index[seq_length + split_idx:]
            insert_query = "INSERT INTO hasil_training (tgl_data, aktual, prediksi, is_test) VALUES (%s, %s, %s, %s)"
            for i in range(len(test_dates)):
                cursor.execute(insert_query, (
                    test_dates[i].strftime('%Y-%m-%d'),
                    float(y_test_inv[i][0]),
                    float(pred_inv[i][0]),
                    1
                ))
            db2.commit()
            cursor.close()
            db2.close()
        except Exception as e_db:
            print(f"Gagal menyimpan data test: {str(e_db)}")
    else:
        mae, rmse, mape = 0.0, 0.0, 0.0

    # -----------------------------------------------------------------
    # 0a. Hitung rata-rata harga dari database untuk konversi Rupiah → Qty
    # -----------------------------------------------------------------
    avg_price = 50000  # nilai default
    try:
        db_avg = get_db_connection()
        df_price = pd.read_sql("SELECT AVG(price) as avg_price FROM data_penjualan WHERE price > 0", db_avg)
        db_avg.close()
        if not df_price.empty and df_price['avg_price'].iloc[0] is not None and df_price['avg_price'].iloc[0] > 0:
            avg_price = float(df_price['avg_price'].iloc[0])
    except Exception:
        pass  # gunakan nilai default

    # -----------------------------------------------------------------
    # 0b. Ambil data historis bulanan untuk grafik historis
    # -----------------------------------------------------------------
    history_monthly = []
    try:
        db_hist = get_db_connection()
        df_hist = pd.read_sql(
            "SELECT tgl_order, total_price FROM data_penjualan WHERE tgl_order IS NOT NULL AND total_price IS NOT NULL ORDER BY tgl_order ASC",
            db_hist
        )
        db_hist.close()
        if not df_hist.empty:
            df_hist['tgl_order'] = pd.to_datetime(df_hist['tgl_order'])
            df_hist['month_key'] = df_hist['tgl_order'].dt.to_period('M')
            grp_hist = df_hist.groupby('month_key')['total_price'].sum().reset_index()
            for _, row_h in grp_hist.iterrows():
                history_monthly.append({
                    "label": row_h['month_key'].strftime('%B %Y'),
                    "total": float(row_h['total_price'])
                })
    except Exception:
        pass

    # -----------------------------------------------------------------
    # 0c. Ambil data historis detail untuk proporsi (item, customer, grup)
    # -----------------------------------------------------------------
    # Query semua data penjualan yang diperlukan
    try:
        db_detail = get_db_connection()
        # Ambil qty_order + info item + customer + grup
        query_detail = "SELECT item, customer_name, item_group, qty_order FROM data_penjualan WHERE qty_order IS NOT NULL"
        df_detail = pd.read_sql(query_detail, db_detail)
        db_detail.close()
    except Exception as e_detail:
        print(f"PYTHON_ERROR: Gagal ambil data detail {str(e_detail)}")
        df_detail = pd.DataFrame()

    # Hitung total qty semua
    total_qty_all = df_detail['qty_order'].sum() if not df_detail.empty else 1

    # Persentase per grup
    group_percentages = {}
    if not df_detail.empty:
        grp = df_detail.groupby('item_group')['qty_order'].sum()
        for g_name, qty in grp.items():
            group_percentages[g_name] = qty / total_qty_all

    # Persentase per item
    item_percentages = {}
    if not df_detail.empty:
        itm = df_detail.groupby('item')['qty_order'].sum()
        for i_name, qty in itm.items():
            item_percentages[i_name] = qty / total_qty_all

    # Persentase per customer
    customer_percentages = {}
    if not df_detail.empty:
        cust = df_detail.groupby('customer_name')['qty_order'].sum()
        for c_name, qty in cust.items():
            customer_percentages[c_name] = qty / total_qty_all

    # Persentase per kombinasi customer-item
    custitem_percentages = {}
    if not df_detail.empty:
        df_detail['cust_item_key'] = df_detail['customer_name'] + '|||' + df_detail['item']
        ci = df_detail.groupby('cust_item_key')['qty_order'].sum()
        for key, qty in ci.items():
            custitem_percentages[key] = qty / total_qty_all

    # -----------------------------------------------------------------
    # 1. Model Full untuk Prediksi 12 Bulan ke Depan (unchanged)
    # -----------------------------------------------------------------

    model_full = Sequential([
        LSTM(32, return_sequences=False, input_shape=(X.shape[1], X.shape[2])),
        Dense(16, activation='relu'),
        Dense(1)
    ])
    model_full.compile(optimizer='adam', loss='mae')
    model_full.fit(X, y, epochs=120, batch_size=4, verbose=0)

    last_date = df_monthly.index[-1]
    
    try:
        future_dates = pd.date_range(start=last_date + pd.offsets.MonthBegin(1), periods=12, freq='ME')
    except Exception:
        future_dates = pd.date_range(start=last_date + pd.offsets.MonthBegin(1), periods=12, freq='M')
        
    future_predictions = []
    current_seq = combined_data[-seq_length:].copy()

    for d in future_dates:
        pred_val = model_full.predict(current_seq.reshape(1, seq_length, X.shape[2]), verbose=0)[0, 0]
        future_predictions.append(pred_val)
        m_val = scaler_time.transform([[d.month]])[0]
        current_seq = np.vstack((current_seq[1:], [pred_val, m_val[0]]))

    future_predictions = scaler_price.inverse_transform(np.array(future_predictions).reshape(-1, 1))

    # -----------------------------------------------------------------
    # 2. Buat prediksi dan alokasikan ke unit serta breakdown
    # -----------------------------------------------------------------
    forecast_list = []
    group_breakdown_totals = {}
    item_breakdown_totals = {}
    item_monthly_forecast = {}      # { item_name: [qty_bln1, qty_bln2, ...] }
    customer_breakdown_totals = {}
    customer_monthly_forecast = {}  # { customer_name: [qty_bln1, ...] }
    custitem_breakdown_totals = {}
    custitem_monthly_forecast = {}  # { "cust|||item": [qty_bln1, ...] }

    for d, v in zip(future_dates, future_predictions.flatten()):
        pred_value = float(v)
        est_qty = round(pred_value / avg_price) if avg_price > 0 else 0

        for g_name, pct in group_percentages.items():
            q = round(est_qty * pct)
            group_breakdown_totals[g_name] = group_breakdown_totals.get(g_name, 0) + q

        for i_name, pct in item_percentages.items():
            q = round(est_qty * pct)
            item_breakdown_totals[i_name] = item_breakdown_totals.get(i_name, 0) + q
            item_monthly_forecast.setdefault(i_name, []).append(q)

        for c_name, pct in customer_percentages.items():
            q = round(est_qty * pct)
            customer_breakdown_totals[c_name] = customer_breakdown_totals.get(c_name, 0) + q
            customer_monthly_forecast.setdefault(c_name, []).append(q)

        for key, pct in custitem_percentages.items():
            q = round(est_qty * pct)
            custitem_breakdown_totals[key] = custitem_breakdown_totals.get(key, 0) + q
            custitem_monthly_forecast.setdefault(key, []).append(q)

        forecast_list.append({
            "tgl_minggu": d.strftime('%Y-%m-%d'),
            "prediksi": pred_value,
            "estimasi_qty": est_qty
        })

    # -----------------------------------------------------------------
    # 3. Susun output JSON lengkap
    # -----------------------------------------------------------------
    output_data = {
        "evaluasi": {"mae": mae, "rmse": rmse, "mape": mape},
        "total_estimasi": float(np.sum(future_predictions)),
        "history_monthly": history_monthly,
        "forecast": forecast_list,
        "group_breakdown": group_breakdown_totals,
        "item_breakdown": item_breakdown_totals,
        "item_monthly_forecast": item_monthly_forecast,
        "customer_breakdown": customer_breakdown_totals,
        "customer_monthly_forecast": customer_monthly_forecast,
        "custitem_breakdown": custitem_breakdown_totals,
        "custitem_monthly_forecast": custitem_monthly_forecast
    }

    json_path = os.path.join(os.path.dirname(__file__), 'hasil_prediksi.json')
    with open(json_path, 'w') as f:
        json.dump(output_data, f, indent=4)
        
    if os.path.exists(log_file_path):
        os.remove(log_file_path)

except Exception as e:
    print(f"PYTHON_ERROR: {str(e)}")
    exit(1)