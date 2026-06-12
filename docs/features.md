# Bảng Tổng hợp Tính năng Hệ thống
*Tài liệu này đóng vai trò như một bản thiết kế tóm tắt các tính năng (Features) đã được triển khai.*

## 1. Nền tảng (Platform Foundation)
- **Framework**: Laravel 11 (Backend) + Vue 3 Inertia.js (Frontend).
- **Authentication**: Hệ thống Đăng nhập / Đăng ký người dùng.
- **Multi-Account Manager**: Quản lý và liên kết nhiều tài khoản Binance trong cùng một hệ thống thông qua API Keys (Hỗ trợ cấu hình `status: Active/Inactive`).

## 2. Hệ thống Đồng bộ Dữ liệu (Data Synchronization Engine)
Được vận hành tự động qua `DataSyncService`, phụ trách thu thập toàn bộ dữ liệu lịch sử và hiện tại từ Binance API:
- **Spot Holdings**: Lấy số dư hiện hành trong ví Spot.
- **Simple Earn Positions**: Lấy số dư coin đang đem đi Staking (Flexible & Locked).
- **Trade History**: Quét toàn bộ lịch sử các lệnh giao dịch Mua/Bán trên sàn giao dịch Spot.
- **P2P History**: Quét lịch sử Mua/Bán coin bằng tiền pháp định (Fiat) qua hệ thống P2P (capital flow).
- **Crypto Transfers**: Quét lịch sử Nạp (Deposit) / Rút (Withdraw) qua mạng lưới Blockchain.
- **Earn Rewards (Hybrid Sync)**: Thu thập lịch sử trả lãi (Rewards) bằng cách kết hợp:
  - *History Fetch*: Quét lùi thời gian lịch sử trả lãi theo từng ngày trong giới hạn 6 tháng của Binance.
  - *Base Catch-up*: Bù đắp số dư lợi nhuận từ trước 6 tháng bằng cách chênh lệch Total Cumulative từ API. Quy đổi tất cả ra tỷ giá USDT tại thời điểm trả thưởng.
- **Miscellaneous Inflows (Swaps, Dust, Airdrops)**: Truy vết toàn bộ các nguồn thu phụ/thay đổi phụ của tài khoản để giải thích nguồn gốc của các đồng coin:
  - *Convert Trade Flow*: Quá trình quy đổi/swap coin trực tiếp trên sàn.
  - *Dust to BNB*: Lịch sử gom tiền lẻ/số dư siêu nhỏ thành BNB.
  - *Asset Dividends*: Lịch sử nhận coin miễn phí từ Airdrop, Launchpool, hoặc Tiền Hoa hồng giới thiệu (Commission).

## 3. Hệ thống Định giá Toàn cầu (Global Price Batching)
- **Cập nhật Giá tập trung (`UpdateAssetPricesJob`)**: Hệ thống tự động gom (batch) tất cả các đồng coin mà người dùng đang nắm giữ thành nhóm 50 coin để gọi API của Binance.
- **Bulk Update**: Xử lý bằng 1 câu lệnh để cập nhật giá chớp nhoáng (Real-time prices) cho tất cả tài khoản, loại bỏ tình trạng thắt cổ chai, treo server.

## 4. Công cụ Tính toán Tài chính (Financial & PnL Engine)
- **Recalculate PnL**: Tự động tính toán lại Trung bình giá (Average Cost) và Cost Basis ngay khi có giao dịch mới (dựa trên thuật toán FIFO/Weighted Average).
- **Realized PnL**: Phân tích các lệnh Bán để tính toán lợi nhuận/thua lỗ đã chốt lời.
- **Unrealized PnL**: Tính toán lợi nhuận/thua lỗ dự kiến dựa trên giá trị hiện tại (Market Value) trừ đi vốn gốc.
- **Daily Snapshots**: Chụp lại tổng giá trị ví (Total Value) và Tổng lợi nhuận (Total PnL) vào 23:55 mỗi đêm để làm dữ liệu vẽ biểu đồ.

## 5. Giao diện Người dùng (User Interface)
- **Dashboard**: Màn hình tổng quan với hệ thống Thẻ KPI (Tổng dư, Realized PnL, Unrealized PnL, Tổng phí, Tổng Earn Rewards). Biểu đồ Line chart thể hiện xu hướng tài sản và biểu đồ Donut thể hiện phân bổ coin.
- **Portfolio**: Bảng hiển thị danh mục đầu tư tích hợp DataTables có khả năng Scroll ngang trên Mobile. Chứa các cột dữ liệu chi tiết như Vốn gốc, Giá trị hiện tại, Earn Rewards, PnL.
- **Asset Details**: Trang hiển thị chi tiết cho một đồng coin cụ thể, liệt kê tất cả giao dịch lịch sử và thay đổi giá.
- **Thiết kế**: Responsive (Mobile-first layout), thiết kế Clean/Modern.
