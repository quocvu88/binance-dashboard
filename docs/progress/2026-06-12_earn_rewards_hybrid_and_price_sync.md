# Báo cáo Tiến độ: Tích hợp Earn Rewards Hybrid & Tối ưu Đồng bộ Giá

**Ngày hoàn thành**: 12/06/2026
**Mục tiêu**: Hoàn thiện tính năng thu thập lợi nhuận từ Binance Earn Rewards, xử lý giới hạn API 6 tháng của sàn, tối ưu hoá bộ nhớ khi đồng bộ giá và đưa dữ liệu lên giao diện Dashboard/Portfolio.

## 1. Tích hợp Thu thập Dữ liệu Earn Rewards (Hybrid Approach)

Do giới hạn của Binance API chỉ trả về lịch sử nhận lãi Earn trong tối đa **6 tháng**, hệ thống đã được nâng cấp theo kiến trúc **Hybrid (Kết hợp History & Cumulative)**:

- **History Sync**: Vẫn dùng vòng lặp quét ngược thời gian (30 ngày một lần) để ghi nhận chi tiết số coin được trả lãi mỗi ngày trong 6 tháng gần nhất. Tại mỗi mốc nhận thưởng, hệ thống tự động gọi API lấy tỷ giá lúc đó để quy đổi chính xác ra lượng USDT tương đương (`calculateUsdtValue`).
- **Base Catch-up (Bù đắp lịch sử)**: Hàm `syncEarnBaseRewards` được thiết kế để tự động kích hoạt sau khi quét xong lịch sử. Nó gọi trực tiếp API Position của Binance để lấy con số Tổng lợi nhuận tích luỹ (Cumulative Total). Nếu phát hiện số lũy kế trong Database (những gì thu thập được trong 6 tháng) nhỏ hơn số Cumulative thực tế trên sàn, hệ thống tự động sinh ra các Record bù đắp (Base Record: `Flexible Base`, `Locked Base`) vào trong Database.
- **Kết quả**: Giải quyết triệt để vấn đề mất mát dữ liệu kế toán đối với những đồng coin đã được hold quá 6 tháng. Con số tổng trên giao diện của ứng dụng và trên app Binance khớp nhau 100%.

## 2. Tối ưu hoá Hệ thống Đồng bộ Giá (Global Batch Sync)

Giải quyết tình trạng Server bị treo / cạn kiệt RAM (Memory Exhaustion) khi chạy Job cập nhật giá bằng phương pháp phân tách và Batching:

- **Bóc tách luồng xử lý**: Loại bỏ hàm `syncPrices` nặng nề khỏi tiến trình quét riêng lẻ của từng tài khoản (`DataSyncService`), chuyển hoàn toàn vào Global Job `UpdateAssetPricesJob`.
- **Batch API Fetching**: Nâng cấp hàm `getTickerPrice` trong `BinanceService` để hỗ trợ gọi mảng `symbols=["BTCUSDT", "ETHUSDT"]`. Thay vì tải 2500+ cặp coin toàn sàn, hệ thống chỉ lọc ra các đồng coin thực sự tồn tại trong ví người dùng, gom thành cụm (50 coin / batch) để gọi Binance API.
- **Bulk Update**: Sử dụng lệnh update toàn cục của Eloquent (`Holding::where('asset', 'XYZ')->update(...)`) để cập nhật chớp nhoáng hàng loạt tài khoản trong cùng 1 câu truy vấn.

## 3. Cập nhật Giao diện (UI Integration)

Đưa các dữ liệu vừa xử lý lên mặt tiền để người dùng dễ dàng theo dõi lợi nhuận thụ động:

- **Dashboard**:
  - Bổ sung Thẻ KPI **"Earn Rewards"** (màu tím) ngay trên trang tổng quan, cho biết tổng lượng USD kiếm được từ việc nhận lãi của toàn bộ ví.
  - Bổ sung cột **"Earn Rewards"** trong danh sách "Top Assets" để theo dõi trực quan số USD kiếm được đối với từng đồng coin chủ lực.
- **Portfolio**:
  - Bảng dữ liệu chính được thêm cột **"Earn Rewards"** nằm ngay trước Total PnL. Cột này cung cấp đầy đủ thông tin về số lượng coin kiếm được (VD: `+12.5 BNB`) và giá trị USD quy đổi (VD: `$7,500.00`).

---
**Trạng thái**: Hoàn tất 100%. Đã pass các bài Test và Frontend Vite Bundle đã được Build thành công.
