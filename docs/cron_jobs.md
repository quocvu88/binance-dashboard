# Danh sách các Tiến trình Tự động (Cron Jobs)
*Tài liệu này lưu trữ danh sách các tác vụ chạy ngầm định kỳ (Scheduled Background Jobs).*

Tất cả các Cron Job được định nghĩa trong file: `routes/console.php`.

## 1. Update Asset Prices Job (`UpdateAssetPricesJob`)
- **Tần suất**: Mỗi 5 phút một lần (`->everyFiveMinutes()`).
- **Chức năng**:
  - Quét tất cả các bảng `holdings` để tìm ra các đồng coin độc nhất mà người dùng trong hệ thống đang nắm giữ.
  - Nhóm các đồng coin lại (Batch 50) và gọi Binance API lấy giá USDT thời gian thực.
  - Dùng Bulk Update để cập nhật `current_price` cho tất cả tài khoản.
  - Ghi nhận lại giá trị vào `AssetPrice` để vẽ biểu đồ lịch sử giá (mỗi giờ lưu 1 mốc dữ liệu).

## 2. Đồng bộ Tài khoản (`SyncBinanceAccountJob`)
- **Tần suất**: Mỗi 1 giờ một lần (`->hourly()`).
- **Chức năng**:
  - Vòng lặp lấy toàn bộ tài khoản có trạng thái `Active`.
  - Dispatch một hàng đợi (Queue) `SyncBinanceAccountJob` cho mỗi tài khoản.
  - Quá trình đồng bộ bao gồm việc quét số dư (Holdings), lịch sử giao dịch (Trades), tiền pháp định P2P, lệnh chuyển Crypto, và tiến trình thu thập lãi suất Earn Rewards khổng lồ.

## 3. Tạo báo cáo Chốt ngày (`CreateDailySnapshotsJob`)
- **Tần suất**: 23:55 mỗi ngày (`->dailyAt('23:55')`).
- **Chức năng**:
  - Thu thập tổng giá trị tài sản (Total Value), tổng PnL hiện hành của từng tài khoản.
  - Lưu vào bảng `daily_snapshots`.
  - Dữ liệu này là cốt lõi để vẽ nên biểu đồ Line Chart hiển thị "Historical Portfolio Value" và "Historical PnL Trend" trên Dashboard.

---
*(Lưu ý: Để các hàm này hoạt động, bạn cần phải thiết lập Cron/Task Scheduler trên Server của bạn (ví dụ: `* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1`).*
