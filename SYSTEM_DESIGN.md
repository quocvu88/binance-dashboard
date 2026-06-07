# HỆ THỐNG QUẢN LÝ DANH MỤC ĐẦU TƯ CRYPTO (PORTFOLIO TRACKER)

Tài liệu này lưu trữ toàn bộ quy trình, kiến trúc và chiến lược đồng bộ dữ liệu đã thống nhất. 
*Tài liệu này sẽ được liên tục cập nhật mỗi khi có thay đổi mới về kiến trúc.*

---

## 1. Mục tiêu Cốt lõi
- Xây dựng Dashboard tổng hợp nhiều tài khoản Binance.
- Bóc tách rõ ràng 3 nguồn tạo ra sự thay đổi tài sản: **Trade PnL (Giao dịch)**, **Earn (Thu nhập thụ động)** và **P2P (Dòng vốn nạp/rút)**.
- Giúp người dùng nhìn nhận được Net ROI (Tỷ suất lợi nhuận ròng) thực tế, loại bỏ cảm giác "lãi ảo" khi giá tăng nhưng vốn rút ra/vào thay đổi.

---

## 2. Công thức tính PnL & Chỉ số

Hệ thống tính toán PnL qua 2 hệ quy chiếu song song để đáp ứng góc nhìn tổng quan lẫn chi tiết:

### 2.1. WAC (Weighted Average Cost - Trung bình gia quyền)
Dùng để xem tổng quan thực trạng danh mục.
- **Giá vốn trung bình:** `New WAC = (Old Qty * Old WAC + New Qty * Buy Price) / (Old Qty + New Qty)`
- **Realized PnL (Đã chốt):** `(Sell Price - Average Cost) * Quantity Sold - Trade Fees`
- **Unrealized PnL (Tạm tính):** `(Current Price - Average Cost) * Current Quantity`

### 2.2. LIFO (Last In First Out - Vào sau Ra trước)
Dùng để soi chi tiết từng lệnh đánh, kiểm tra xem lệnh Sell này đang cắt lỗ hay chốt lời cho đợt gom (Buy) gần nhất nào.
- Quản lý qua bảng `trade_lots`. Mỗi lệnh BUY tạo ra 1 "Lô" (Lot).
- Khi có lệnh SELL, hệ thống trừ lùi số lượng (`take`) vào Lô gần nhất.
- Trừ hết Lô gần nhất thì rớt xuống Lô cũ hơn (Lots exhaustion).
- `LIFO PnL = Tổng của ((Sell Price - Buy Price của Lô tương ứng) * take)`

### 2.3. P2P & Earn
- **Dòng vốn P2P (Capital Flows):** Theo dõi Inflow (VND -> USDT) và Outflow (USDT -> VND) để ra được số Vốn Đầu Tư Gốc.
- **Earn Rewards:** Tích lũy số lượng coin nhận được mỗi ngày quy ra USDT tại thời điểm nhận.

---

## 3. Chiến lược Đồng bộ Binance API

Để tránh dính Rate Limit (Weight quá tải) hoặc bị khóa API Key, thuật toán đồng bộ chia làm 2 giai đoạn:

### Pha 1: Initial Sync (Quét toàn bộ lịch sử)
1. Chỉ quét `myTrades` với các Symbol do người dùng cấu hình (bảng `account_sync_symbols`) hoặc đang Hold.
2. Dùng kỹ thuật **Pagination Cuốn Chiếu**: Bắt đầu gọi với `startTime = ngày_bắt_đầu`. Nếu trả về 1000 records, gán `startTime = record_thứ_1000_time + 1ms` rồi loop tiếp.
3. **Chống Rate Limit:** Cứ mỗi 50 API requests sẽ `sleep(60)` giây.

### Pha 2: Incremental Sync (Cron Job / Nút Run Now)
1. Chỉ gọi 1 request/Symbol.
2. `startTime` được lấy từ thời gian của Trade gần nhất trong Database.

---

## 4. Thiết kế Database Schema
*(Mã nguồn Migration để chạy khi Localhost được sửa xong)*

```php
        // Bảng PnL Mở Rộng
        Schema::table('trades', function (Blueprint $table) {
            $table->decimal('wac_pnl', 20, 8)->default(0)->after('realized_pnl');
            $table->decimal('lifo_pnl', 20, 8)->default(0)->after('wac_pnl');
        });

        // Bảng Lô Giao Dịch (LIFO Lots)
        Schema::create('trade_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('binance_accounts')->cascadeOnDelete();
            $table->string('asset');
            $table->foreignId('trade_id')->constrained('trades')->cascadeOnDelete();
            $table->decimal('quantity', 20, 8);
            $table->decimal('remaining_quantity', 20, 8);
            $table->decimal('price', 20, 8);
            $table->decimal('usdt_value', 20, 8);
            $table->timestamps();
            $table->index(['account_id', 'asset', 'remaining_quantity']);
        });

        // Bảng P2P (Capital Flows)
        Schema::create('capital_flows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('binance_accounts')->cascadeOnDelete();
            $table->string('type'); // BUY (Inflow) / SELL (Outflow)
            $table->decimal('fiat_amount', 20, 8);
            $table->string('fiat_currency')->default('VND');
            $table->decimal('asset_amount', 20, 8);
            $table->string('asset')->default('USDT');
            $table->decimal('rate', 20, 8);
            $table->string('order_no')->unique();
            $table->timestamp('completed_at');
            $table->timestamps();
        });

        // Bảng Lãi Earn
        Schema::create('earn_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('binance_accounts')->cascadeOnDelete();
            $table->string('asset');
            $table->decimal('amount', 20, 8);
            $table->decimal('usdt_value', 20, 8)->default(0);
            $table->string('type'); // Flexible, Locked
            $table->timestamp('reward_time');
            $table->timestamps();
            $table->unique(['account_id', 'asset', 'type', 'reward_time']);
        });
```

---

## 5. Changelog / Lịch sử Cập nhật
- **[2026-06-06]** Khởi tạo tài liệu. Thống nhất áp dụng song song LIFO và WAC PnL, đồng thời thiết lập cơ chế chặn Rate Limit khi chạy quét dữ liệu lịch sử Trades dài hạn.
