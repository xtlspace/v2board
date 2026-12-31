<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,minimum-scale=1,user-scalable=no">
    <title>{{$title}} - 用户画像</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="/assets/admin-theme/vendor/echarts.min.js?v={{$version}}"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background: #f0f2f5; color: #333; }
        a { text-decoration: none; color: inherit; }

        .header { height: 64px; background: #fff; display: flex; align-items: center; justify-content: space-between; padding: 0 24px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); position: sticky; top: 0; z-index: 50; }
        .header h1 { font-size: 18px; font-weight: 600; color: #333; }

        .content { padding: 24px; max-width: 1400px; margin: 0 auto; }

        .card { background: #fff; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.06); margin-bottom: 24px; }
        .card-body { padding: 20px 24px; }

        .tabs { display: flex; gap: 0; border-bottom: 2px solid #f0f0f0; margin-bottom: 20px; }
        .tab-btn { padding: 10px 20px; font-size: 14px; cursor: pointer; border: none; background: none; color: #888; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.2s; }
        .tab-btn:hover { color: #1890ff; }
        .tab-btn.active { color: #1890ff; border-bottom-color: #1890ff; font-weight: 600; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }

        .filter-form { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; }
        .filter-group { display: flex; flex-direction: column; gap: 4px; }
        .filter-group label { font-size: 12px; color: #888; font-weight: 500; }
        .filter-group input,
        .filter-group select { padding: 6px 10px; border: 1px solid #d9d9d9; border-radius: 4px; font-size: 13px; min-width: 140px; outline: none; transition: border-color 0.2s; background: #fff; }
        .filter-group input:focus,
        .filter-group select:focus { border-color: #1890ff; box-shadow: 0 0 0 2px rgba(24,144,255,0.2); }
        .filter-group input { min-width: 120px; }
        .filter-chips { display: flex; flex-wrap: wrap; gap: 8px; margin: -4px 0 14px; }
        .filter-chip { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border: 1px solid #91d5ff; border-radius: 14px; background: #e6f7ff; color: #096dd9; font-size: 12px; }
        .filter-chip .remove { cursor: pointer; font-weight: 700; line-height: 1; }
        .filter-chip .remove:hover { color: #ff4d4f; }
        .filter-chip.clear-all { border-color: #d9d9d9; background: #fff; color: #666; cursor: pointer; }
        .quick-filter { color: #1890ff; cursor: pointer; }
        .quick-filter:hover { text-decoration: underline; }
        .btn { padding: 7px 16px; border: none; border-radius: 4px; font-size: 13px; cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 6px; }
        .btn-primary { background: #1890ff; color: #fff; }
        .btn-primary:hover { background: #40a9ff; }
        .btn-danger { background: #ff4d4f; color: #fff; }
        .btn-danger:hover { background: #ff7875; }
        .btn-warning { background: #faad14; color: #fff; }
        .btn-warning:hover { background: #ffc53d; }
        .btn-success { background: #52c41a; color: #fff; }
        .btn-success:hover { background: #73d13d; }
        .btn-default { background: #fff; color: #333; border: 1px solid #d9d9d9; }
        .btn-default:hover { color: #1890ff; border-color: #1890ff; }
        .btn-sm { padding: 4px 10px; font-size: 12px; }

        .table-wrapper { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        table th { background: #fafafa; font-weight: 600; color: #555; text-align: left; padding: 12px 16px; border-bottom: 1px solid #f0f0f0; white-space: nowrap; }
        table th.sortable { cursor: pointer; user-select: none; }
        table th.sortable:hover { color: #1890ff; }
        table th i.fa-sort { margin-left: 4px; opacity: 0.3; font-size: 11px; }
        table th.active i.fa-sort { opacity: 1; color: #1890ff; }
        table td { padding: 10px 16px; border-bottom: 1px solid #f0f0f0; }
        table tr:hover td { background: #fafafa; }
        .col-id { width: 60px; color: #999; }
        .col-user { width: 70px; }
        .col-ip { width: 165px; font-family: monospace; white-space: nowrap; }
        .col-time { width: 160px; white-space: nowrap; }
        .col-actions { width: 100px; text-align: center; }
        .user-agent-cell { max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .col-region { min-width: 160px; }
        .alive-cell { max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ip-lookup { margin-left: 6px; color: #1890ff; }
        .ip-lookup:hover { color: #40a9ff; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: 12px; background: #f0f0f0; }
        .badge-country { background: #e6f7ff; color: #1890ff; }
        .badge-isp { background: #f6ffed; color: #52c41a; }
        .badge-type { background: #f0f0f0; color: #666; }
        .badge-enable { background: #f6ffed; color: #52c41a; }
        .badge-disable { background: #fff2f0; color: #ff4d4f; }
        .badge-success { background: #f6ffed; color: #52c41a; }
        .badge-warning { background: #fffbe6; color: #faad14; }
        .badge-danger { background: #fff2f0; color: #ff4d4f; }
        .badge-orange { background: #fff7e6; color: #fa8c16; }
        .badge-muted { background: #f5f5f5; color: #999; }
        .badge-online { background: #f6ffed; color: #52c41a; margin-left: 6px; }
        .node-ip-tag { color: #999; font-size: 12px; margin-left: 2px; }
        .risk-ignored-row td { background: #fafafa; color: #999; }
        .risk-ignored-row td a { color: #99a9bd !important; }
        .risk-ignored-row .badge { opacity: .65; }
        .risk-rule-list { display: flex; flex-direction: column; gap: 12px; }
        .risk-rule { border: 1px solid #f0f0f0; border-radius: 6px; padding: 12px; background: #fafafa; }
        .risk-rule-head { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 8px; }
        .risk-rule-head input[type="text"],
        .risk-rule-head select { padding: 5px 8px; border: 1px solid #d9d9d9; border-radius: 4px; font-size: 13px; }
        .risk-rule-head .rr-name { width: 160px; }
        .risk-rule-head .rr-match-label { font-size: 12px; color: #888; }
        .rr-groups { display: flex; flex-direction: column; gap: 10px; }
        .rr-group { border: 1px solid #ececec; border-radius: 6px; padding: 10px 12px; background: #fff; }
        .rr-group-head { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 4px; }
        .rr-group-title { font-size: 13px; font-weight: 600; color: #595959; min-width: 36px; }
        .rr-group-head select { padding: 4px 8px; border: 1px solid #d9d9d9; border-radius: 4px; font-size: 12px; }
        .rr-group-conditions { display: flex; flex-direction: column; gap: 6px; }
        .risk-rule-row { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border: 1px solid #f0f0f0; border-radius: 6px; background: #fafafa; }
        .risk-rule-row-name { flex: 1; min-width: 0; font-size: 13px; color: #333; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .risk-color-dot { width: 8px; height: 8px; border-radius: 50%; flex: 0 0 8px; }
        .risk-color-dot.dot-red { background: #ff4d4f; }
        .risk-color-dot.dot-orange { background: #fa8c16; }
        .risk-color-dot.dot-yellow { background: #faad14; }
        .risk-rule-cond { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 6px; }
        .risk-rule-cond select,
        .risk-rule-cond input { padding: 5px 8px; border: 1px solid #d9d9d9; border-radius: 4px; font-size: 13px; }
        .risk-rule-cond .cond-value { width: 160px; }
        .text-muted { color: #999; }

        .pagination { display: flex; align-items: center; justify-content: space-between; padding: 16px 0 0; }
        .pagination-info { font-size: 13px; color: #888; }
        .pagination-controls { display: flex; align-items: center; gap: 8px; }
        .pagination-controls button { min-width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; }
        .pagination-controls span { font-size: 13px; color: #555; padding: 0 4px; }
        .page-size-select { padding: 4px 8px; border: 1px solid #d9d9d9; border-radius: 4px; font-size: 13px; outline: none; }

        .loading { text-align: center; padding: 60px 0; color: #999; }
        .loading i { font-size: 32px; animation: spin 1s linear infinite; }
        @keyframes spin { 100% { transform: rotate(360deg); } }
        .empty-state { text-align: center; padding: 60px 0; color: #ccc; }
        .empty-state i { font-size: 48px; margin-bottom: 12px; }
        .empty-state p { font-size: 14px; }
        .error-state { text-align: center; padding: 60px 0; color: #ff4d4f; }

        .toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .toolbar-title { font-size: 15px; font-weight: 600; }

        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.45); z-index: 1000; align-items: center; justify-content: center; }
        .modal-overlay.show { display: flex; }
        .modal { background: #fff; border-radius: 8px; width: 560px; max-width: 90vw; max-height: 85vh; overflow-y: auto; box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; padding: 16px 24px; border-bottom: 1px solid #f0f0f0; }
        .modal-header h3 { font-size: 16px; }
        .modal-close { cursor: pointer; font-size: 18px; color: #999; }
        .modal-close:hover { color: #333; }
        .modal-body { padding: 20px 24px; }
        .modal-footer { padding: 12px 24px; border-top: 1px solid #f0f0f0; display: flex; justify-content: flex-end; gap: 8px; }
        .form-row { margin-bottom: 14px; }
        .form-row label { display: block; font-size: 13px; font-weight: 500; color: #555; margin-bottom: 4px; }
        .form-row input, .form-row select { width: 100%; padding: 7px 10px; border: 1px solid #d9d9d9; border-radius: 4px; font-size: 13px; outline: none; }
        .form-row input:focus, .form-row select:focus { border-color: #1890ff; box-shadow: 0 0 0 2px rgba(24,144,255,0.2); }
        .form-row .hint { font-size: 11px; color: #999; margin-top: 2px; }
        .form-inline { display: flex; gap: 10px; }
        .form-inline .form-row { flex: 1; }
        .rule-help-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 16px;
            height: 16px;
            margin-left: 4px;
            border-radius: 50%;
            background: #e6f4ff;
            color: #1890ff;
            font-size: 12px;
            font-weight: 600;
            line-height: 1;
            cursor: pointer;
            vertical-align: middle;
            user-select: none;
            transition: all .15s ease;
        }
        .rule-help-icon:hover,
        .rule-help-icon.active { background: #1890ff; color: #fff; }
        .rule-help-popover {
            position: fixed;
            z-index: 1300;
            width: 340px;
            max-width: calc(100vw - 24px);
            max-height: 70vh;
            overflow-y: auto;
            padding: 12px 14px;
            border: 1px solid #e8ecf2;
            border-radius: 8px;
            background: #fff;
            box-shadow: 0 6px 24px rgba(0, 0, 0, .18);
            color: #555;
            font-size: 12px;
            font-weight: 400;
            line-height: 1.75;
        }
        .rule-help-popover .rule-help-title {
            margin-bottom: 6px;
            color: #333;
            font-size: 13px;
            font-weight: 600;
        }
        .rule-help-popover p { margin: 0 0 6px; }
        .rule-help-popover ul { margin: 4px 0; padding-left: 18px; }
        .rule-help-popover li { margin: 2px 0; }
        .rule-help-popover code {
            padding: 1px 4px;
            border-radius: 3px;
            background: #f5f7fa;
            color: #c7254e;
            font-family: monospace;
        }

        .server-host { font-family: monospace; font-size: 12px; color: #1890ff; }
        .arrow { color: #999; margin: 0 6px; }
        .rule-condition-tags { display: flex; flex-wrap: wrap; gap: 4px; }
        .rule-condition-tag { display: inline-block; padding: 1px 6px; border: 1px solid #e8ecf2; border-radius: 4px; background: #f5f7fa; color: #555; font-size: 12px; line-height: 1.6; }
        .rule-replace-arrow { color: #999; margin: 0 6px; }
        .rule-form-error { display: none; margin-bottom: 12px; padding: 8px 10px; border-radius: 4px; background: #fff2f0; color: #ff4d4f; font-size: 13px; }
        .rule-test-result { margin-top: 12px; padding: 12px; border-radius: 6px; background: #f7f9fc; border: 1px solid #e8ecf2; font-size: 13px; line-height: 1.8; color: #333; min-height: 44px; }
        .rule-test-result .text-muted { color: #999; }
        .risk-sortable { cursor: pointer; user-select: none; }
        .risk-sortable:hover { color: #1890ff; }
        .alive-sortable { cursor: pointer; user-select: none; }
        .alive-sortable:hover { color: #1890ff; }
        .alive-sortable.active i.fa-sort { opacity: 1; color: #1890ff; }
        .alive-sortable i.fa-sort { margin-left: 4px; opacity: 0.3; font-size: 11px; }
        .risk-sortable i.fa-sort { margin-left: 4px; opacity: 0.3; font-size: 11px; }
        .risk-sortable.active i.fa-sort { opacity: 1; color: #1890ff; }
        .filter-group .risk-types { display: flex; flex-wrap: wrap; gap: 8px 18px; align-items: center; min-height: 33px; }
        .filter-group .risk-type { display: inline-flex; flex-direction: row; align-items: center; gap: 5px; font-size: 13px; color: #555; font-weight: 400; cursor: pointer; }
        .filter-group .risk-type input[type="checkbox"],
        .filter-group .risk-type input[type="radio"] { margin: 0; min-width: 0; width: auto; padding: 0; }
        .filter-group .risk-type .risk-threshold { width: 58px; min-width: 0; padding: 3px 6px; font-size: 12px; }
        .api-list { display: flex; flex-direction: column; gap: 8px; }
        .api-row { display: flex; gap: 8px; align-items: center; }
        .api-row .api-url { flex: 1; min-width: 0; padding: 6px 10px; border: 1px solid #d9d9d9; border-radius: 4px; font-size: 13px; }
        .api-row .btn { flex: 0 0 auto; }
        .provider-list { display: flex; flex-wrap: wrap; gap: 10px 24px; padding: 4px 0 8px; }
        .provider-item { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: #555; cursor: pointer; }
        .provider-item input { margin: 0; }
        .risk-tags { display: inline-flex; flex-wrap: wrap; gap: 4px; }
        .risk-provinces { display: inline-block; max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: bottom; }
        .mismatch-row td { background: #fff1f0; }
        .mismatch-province { color: #ff4d4f; font-weight: 600; }
        .overseas-row td { background: #fff1f0; color: #ff4d4f; }
        .province-diff-row td { background: #fffbe6; color: #d48806; }
        .danger-link { color: #ff4d4f; }
        .danger-link:hover { color: #ff7875; }

        .distribution-toolbar { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; margin-bottom: 16px; }
        .distribution-toolbar .group { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
        .distribution-toolbar label { font-size: 13px; color: #666; margin: 0; }
        .distribution-toolbar .btn.active { background: #1890ff; color: #fff; border-color: #1890ff; }
        .distribution-toolbar input[type="number"] { width: 90px; padding: 6px 8px; border: 1px solid #d9d9d9; border-radius: 4px; font-size: 13px; outline: none; }
        .distribution-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 12px; margin-bottom: 16px; }
        .summary-card { background: #fafafa; border: 1px solid #f0f0f0; border-radius: 6px; padding: 14px 16px; }
        .summary-card .label { font-size: 12px; color: #888; }
        .summary-card .value { font-size: 22px; font-weight: 600; color: #333; margin-top: 4px; }
        .summary-card .sub { font-size: 12px; color: #999; margin-top: 4px; }
        .detail-summary { grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 10px; }
        .detail-summary .summary-card { display: flex; flex-direction: column; gap: 8px; padding: 10px 12px; }
        .detail-summary .summary-field + .summary-field { padding-top: 8px; border-top: 1px dashed #f0f0f0; }
        .detail-summary .summary-field.summary-pairs { gap: 20px; }
        .detail-summary .summary-pairs .pair { display: flex; gap: 8px; min-width: 0; }
        .detail-summary .summary-pairs .pair .label { flex: 0 0 52px; line-height: 18px; }
        .ip-loc { margin-left: 6px; font-weight: 400; color: #999; }
        .detail-summary .summary-field { display: flex; align-items: flex-start; gap: 8px; min-width: 0; }
        .detail-summary .summary-field .label { flex: 0 0 52px; line-height: 18px; }
        .detail-summary .field-body { flex: 1; min-width: 0; }
        .detail-summary .value { font-size: 13px; line-height: 18px; font-weight: 600; color: #333; margin-top: 0; overflow-wrap: anywhere; word-break: normal; }
        .detail-summary .sub { font-size: 11px; line-height: 15px; margin-top: 1px; }
        .detail-section { margin-bottom: 18px; }
        #detailResult { scroll-margin-top: 80px; }
        .detail-section-title { display: flex; align-items: baseline; gap: 8px; font-size: 14px; font-weight: 600; color: #333; margin-bottom: 10px; padding-left: 8px; border-left: 3px solid #1890ff; line-height: 18px; }
        .detail-section-title .text-muted { font-size: 12px; font-weight: 400; color: #999; }
        .detail-user-link { color: #1890ff; cursor: pointer; font-weight: 600; }
        .detail-user-link:hover { text-decoration: underline; }
        .detail-empty { padding: 14px 16px; font-size: 13px; color: #999; background: #fafafa; border: 1px dashed #e8e8e8; border-radius: 6px; }
        .invite-row { display: flex; flex-wrap: wrap; gap: 4px 12px; font-size: 13px; line-height: 20px; }
        .invite-id { color: #999; }
        .invite-list { display: flex; flex-direction: column; gap: 6px; max-height: 480px; overflow: auto; }
        .invite-list .invite-row { padding: 4px 6px; border-radius: 4px; background: #fff; }
        .invite-list .invite-row:hover { background: #f0f7ff; }
        .order-status { display: inline-block; padding: 1px 8px; border-radius: 10px; font-size: 12px; }
        .order-status.s0 { background: #fff7e6; color: #d46b08; }
        .order-status.s1 { background: #f6ffed; color: #389e0d; }
        .order-status.s2 { background: #f5f5f5; color: #8c8c8c; }
        .order-status.s3 { background: #e6f7ff; color: #096dd9; }
        .order-status.s4 { background: #f9f0ff; color: #722ed1; }
        .detail-orders-table { min-width: 700px; }
        .detail-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; }
        .detail-actions-card { margin-top: auto; padding-top: 2px; gap: 6px; }
        .detail-actions-card .btn { padding: 4px 8px; font-size: 12px; }
        .detail-actions-card .detail-count { min-width: 16px; line-height: 16px; margin-left: 4px; padding: 0 4px; font-size: 11px; }
        .detail-actions .detail-count { display: inline-block; min-width: 20px; margin-left: 6px; padding: 0 6px; border-radius: 10px; background: #e6f7ff; color: #096dd9; font-size: 12px; text-align: center; line-height: 18px; }
        .detail-modal-table { max-height: 60vh; overflow: auto; }
        .distribution-map-wrap { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 16px; }
        .china-map { width: 100%; height: 600px; }
        .province-rank { max-height: 600px; overflow: auto; border: 1px solid #f0f0f0; border-radius: 6px; }
        .province-rank-item { display: flex; justify-content: space-between; padding: 9px 12px; border-bottom: 1px solid #f5f5f5; font-size: 13px; }
        .province-rank-item:last-child { border-bottom: none; }
        .province-rank-item:hover { background: #fafafa; }
        .province-rank-item .name { color: #555; }
        .province-rank-item .count { color: #1890ff; font-weight: 600; }

        @media (max-width: 900px) {
            .distribution-map-wrap { grid-template-columns: 1fr; }
            .china-map { height: 420px; }
            .province-rank { max-height: 360px; }
        }

        @media (max-width: 768px) {
            .tabs { overflow-x: auto; -webkit-overflow-scrolling: touch; padding-bottom: 2px; }
            .tab-btn { flex: 0 0 auto; }
            .detail-summary { grid-template-columns: 1fr; }
            .detail-actions .btn { flex: 1 1 100%; justify-content: center; }
            .detail-actions-card .btn { flex: 1 1 0; }
            .detail-resolve-actions { gap: 6px; }
            .detail-resolve-actions .btn { padding-left: 6px; padding-right: 6px; font-size: 12px; }
            .modal { width: 96vw !important; max-height: 92vh; }
            .modal-body { padding: 14px; }
            .modal-header { padding: 12px 14px; }
            .detail-modal-table { max-height: 52vh; }
            .detail-orders-table { min-width: 0; }
            .detail-orders-table thead { display: none; }
            .detail-orders-table tbody,
            .detail-orders-table tr,
            .detail-orders-table td { display: block; width: 100%; }
            .detail-orders-table tr { border: 1px solid #f0f0f0; border-radius: 6px; margin-bottom: 8px; padding: 4px 0; }
            .detail-orders-table tr:hover td { background: transparent; }
            .detail-orders-table td { display: flex; gap: 10px; border: none; padding: 5px 12px; overflow-wrap: anywhere; }
            .detail-orders-table td::before { content: attr(data-label); flex: 0 0 62px; color: #999; }
            .detail-orders-table td:last-child { padding-bottom: 8px; }
            .detail-orders-table .order-trade-no { font-family: monospace; word-break: break-all; }
            .filter-group input, .filter-group select { min-width: 100px; }
            .modal { width: 95vw; }
            .form-inline { flex-direction: column; }
        }
    </style>
</head>
<body>
<header class="header">
    <h1>用户画像</h1>
</header>

<div class="content">
    <div class="card">
        <div class="card-body">
            <div class="tabs">
                <button class="tab-btn active" data-tab="tabLogs">订阅记录</button>
                <button class="tab-btn" data-tab="tabAlive">在线记录</button>
                <button class="tab-btn" data-tab="tabDistribution">在线分布</button>
                <button class="tab-btn" data-tab="tabDetail">用户详情</button>
                <button class="tab-btn" data-tab="tabRules">替换规则</button>
                <button class="tab-btn" data-tab="tabRisk">风险筛查</button>
                <button class="tab-btn" data-tab="tabSettings">设置</button>
            </div>

            <div id="tabLogs" class="tab-content active">
                <div class="filter-form" id="filterForm">
                    <div class="filter-group">
                        <label>时间范围</label>
                        <select id="filterDateRange">
                            <option value="">全部</option>
                            <option value="today">今天</option>
                            <option value="7d">近7天</option>
                            <option value="30d">近30天</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>User ID</label>
                        <input type="text" id="filterUserId" placeholder="精确搜索，支持 > < >= <=">
                    </div>
                    <div class="filter-group">
                        <label>User-Agent</label>
                        <input type="text" id="filterUserAgent" placeholder="关键字搜索，FULL:前缀精确匹配">
                    </div>
                    <div class="filter-group">
                        <label>IP 地址</label>
                        <input type="text" id="filterIp" placeholder="关键字搜索">
                    </div>
                    <div class="filter-group">
                        <label>国家</label>
                        <select id="filterCountry">
                            <option value="">全部</option>
                            <option value="mainland">中国大陆</option>
                            <option value="other">其他</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>地区</label>
                        <select id="filterRegion" disabled>
                            <option value="">请先选择国家</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>城市</label>
                        <input type="text" id="filterCity" placeholder="关键字搜索">
                    </div>
                    <div class="filter-group">
                        <label>运营商</label>
                        <input type="text" id="filterIsp" placeholder="输入运营商关键字，如 电信 / 联通 / 移动">
                    </div>
                    <div class="filter-group" style="padding-bottom:1px">
                        <label>&nbsp;</label>
                        <div style="display:flex;gap:8px">
                            <button class="btn btn-primary" id="searchBtn"><i class="fas fa-search"></i>搜索</button>
                            <button class="btn btn-default" id="resetBtn"><i class="fas fa-undo"></i>重置</button>
                            <button class="btn btn-danger" id="clearBtn"><i class="fas fa-trash"></i>清除</button>
                        </div>
                    </div>
                </div>
                <div class="filter-chips" id="filterChips"></div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th class="col-id sortable" data-sort="id">ID <i class="fas fa-sort"></i></th>
                                <th class="col-user sortable" data-sort="user_id">User <i class="fas fa-sort"></i></th>
                                <th class="col-ip sortable" data-sort="ip">订阅IP <i class="fas fa-sort"></i></th>
                                <th class="col-region sortable" data-sort="ip_region">地区 <i class="fas fa-sort"></i></th>
                                <th>在线记录</th>
                                <th class="sortable" data-sort="user_agent">User-Agent <i class="fas fa-sort"></i></th>
                                <th class="col-time sortable active" data-sort="created_at">时间 <i class="fas fa-sort"></i></th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <tr><td colspan="7"><div class="loading"><i class="fas fa-spinner"></i><p>加载中...</p></div></td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="pagination">
                    <div class="pagination-info" id="paginationInfo">共 0 条</div>
                    <div class="pagination-controls">
                        <span>每页</span>
                        <select class="page-size-select" id="pageSizeSelect">
                            <option value="10">10</option>
                            <option value="20">20</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span>条</span>
                        <button class="btn btn-default btn-sm" id="prevPage" disabled><i class="fas fa-chevron-left"></i></button>
                        <span id="pageInfo">0/0</span>
                        <button class="btn btn-default btn-sm" id="nextPage" disabled><i class="fas fa-chevron-right"></i></button>
                    </div>
                </div>
            </div>

            <div id="tabAlive" class="tab-content">
                <div class="filter-form">
                    <div class="filter-group">
                        <label>时间范围</label>
                        <select id="aliveDateRange">
                            <option value="">全部</option>
                            <option value="today">今天</option>
                            <option value="7d">近7天</option>
                            <option value="30d">近30天</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>User ID</label>
                        <input type="text" id="aliveUserId" placeholder="精确搜索，支持 > < >= <=">
                    </div>
                    <div class="filter-group">
                        <label>IP 地址</label>
                        <input type="text" id="aliveIp" placeholder="关键字搜索">
                    </div>
                    <div class="filter-group">
                        <label>国家</label>
                        <select id="aliveCountry">
                            <option value="">全部</option>
                            <option value="mainland">中国大陆</option>
                            <option value="other">其他</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>地区</label>
                        <select id="aliveRegion" disabled>
                            <option value="">请先选择国家</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>城市</label>
                        <input type="text" id="aliveCity" placeholder="关键字搜索">
                    </div>
                    <div class="filter-group">
                        <label>运营商</label>
                        <input type="text" id="aliveIsp" placeholder="输入运营商关键字">
                    </div>
                    <div class="filter-group">
                        <label>上报节点</label>
                        <select id="aliveNode">
                            <option value="">全部</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>记录类型</label>
                        <select id="aliveIpKind">
                            <option value="">全部</option>
                            <option value="user">仅用户 IP</option>
                            <option value="node">仅节点 IP</option>
                        </select>
                    </div>
                    <div class="filter-group" style="padding-bottom:1px">
                        <label>&nbsp;</label>
                        <div style="display:flex;gap:8px">
                            <button class="btn btn-primary" id="aliveSearchBtn"><i class="fas fa-search"></i>搜索</button>
                            <button class="btn btn-default" id="aliveResetBtn"><i class="fas fa-undo"></i>重置</button>
                            <button class="btn btn-danger" id="aliveClearBtn"><i class="fas fa-trash"></i>清除</button>
                        </div>
                    </div>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th class="col-id alive-sortable" data-sort="id">ID <i class="fas fa-sort"></i></th>
                                <th class="col-user alive-sortable" data-sort="user_id">User <i class="fas fa-sort"></i></th>
                                <th class="col-ip alive-sortable" data-sort="ip">IP <i class="fas fa-sort"></i></th>
                                <th class="col-region alive-sortable" data-sort="province">地区 <i class="fas fa-sort"></i></th>
                                <th class="alive-sortable" data-sort="provider">运营商 <i class="fas fa-sort"></i></th>
                                <th class="alive-sortable" data-sort="node_id">上报节点 <i class="fas fa-sort"></i></th>
                                <th class="col-time alive-sortable active" data-sort="last_seen_at">最近在线 <i class="fas fa-sort"></i></th>
                                <th class="col-actions">操作</th>
                            </tr>
                        </thead>
                        <tbody id="aliveBody">
                            <tr><td colspan="8"><div class="loading"><i class="fas fa-spinner"></i><p>加载中...</p></div></td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="pagination">
                    <div class="pagination-info" id="aliveTotalInfo">共 0 条</div>
                    <div class="pagination-controls">
                        <span>每页</span>
                        <select class="page-size-select" id="alivePageSize">
                            <option value="10">10</option>
                            <option value="20">20</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span>条</span>
                        <button class="btn btn-default btn-sm" id="alivePrevPage" disabled><i class="fas fa-chevron-left"></i></button>
                        <span id="alivePageInfo">0/0</span>
                        <button class="btn btn-default btn-sm" id="aliveNextPage" disabled><i class="fas fa-chevron-right"></i></button>
                    </div>
                </div>
            </div>

            <div id="tabDistribution" class="tab-content">
                <div class="distribution-toolbar">
                    <div class="group" id="distributionRangeGroup">
                        <label>数据范围</label>
                        <button class="btn btn-default btn-sm active" data-range="1h">1小时</button>
                        <button class="btn btn-default btn-sm" data-range="1d">1天</button>
                        <button class="btn btn-default btn-sm" data-range="7d">7天</button>
                        <button class="btn btn-default btn-sm" data-range="30d">30天</button>
                    </div>
                    <div class="group" id="distributionProviderGroup">
                        <label>运营商</label>
                        <button class="btn btn-default btn-sm active" data-provider="all">全部</button>
                        <button class="btn btn-default btn-sm" data-provider="telecom">电信</button>
                        <button class="btn btn-default btn-sm" data-provider="unicom">联通</button>
                        <button class="btn btn-default btn-sm" data-provider="mobile">移动</button>
                        <button class="btn btn-default btn-sm" data-provider="cable">广电</button>
                        <button class="btn btn-default btn-sm" data-provider="edu">教育网</button>
                        <button class="btn btn-default btn-sm" data-provider="other">其他</button>
                    </div>
                    <div class="group">
                        <label>保留</label>
                        <input type="number" id="cleanupDays" value="30" min="1" max="3650">
                        <label>天</label>
                        <button class="btn btn-danger btn-sm" id="cleanupHistoryBtn"><i class="fas fa-trash"></i>清理历史数据</button>
                    </div>
                </div>

                <div class="distribution-summary">
                    <div class="summary-card">
                        <div class="label" id="distTotalLabel">去重用户</div>
                        <div class="value" id="distTotal">0</div>
                    </div>
                    <div class="summary-card">
                        <div class="label">覆盖省份</div>
                        <div class="value" id="distProvinces">0</div>
                    </div>
                    <div class="summary-card">
                        <div class="label">电信</div>
                        <div class="value" id="distTelecom">0</div>
                    </div>
                    <div class="summary-card">
                        <div class="label">联通</div>
                        <div class="value" id="distUnicom">0</div>
                    </div>
                    <div class="summary-card">
                        <div class="label">移动</div>
                        <div class="value" id="distMobile">0</div>
                    </div>
                    <div class="summary-card">
                        <div class="label">广电</div>
                        <div class="value" id="distCable">0</div>
                    </div>
                    <div class="summary-card">
                        <div class="label">教育网</div>
                        <div class="value" id="distEdu">0</div>
                    </div>
                    <div class="summary-card">
                        <div class="label">其他</div>
                        <div class="value" id="distOther">0</div>
                    </div>
                </div>

                <div class="distribution-map-wrap">
                    <div id="chinaMap" class="china-map"></div>
                    <div class="province-rank" id="provinceRank">
                        <div class="empty-state"><i class="fas fa-spinner"></i><p>加载中...</p></div>
                    </div>
                </div>
            </div>

            <div id="tabDetail" class="tab-content">
                <div class="filter-form">
                    <div class="filter-group">
                        <label>User ID</label>
                        <input type="text" id="detailUserId" placeholder="输入用户 ID 查询">
                    </div>
                    <div class="filter-group" style="padding-bottom:1px">
                        <label>&nbsp;</label>
                        <div style="display:flex;gap:8px">
                            <button class="btn btn-primary" id="detailSearchBtn"><i class="fas fa-search"></i>查询</button>
                        </div>
                    </div>
                </div>

                <div id="detailEmpty" class="empty-state">
                    <i class="fas fa-user"></i>
                    <p>输入用户 ID 查看该用户的订阅记录和在线记录</p>
                </div>

                <div id="detailResult" style="display:none">
                    <div class="detail-section">
                        <div class="detail-section-title">基本信息</div>
                        <div class="distribution-summary detail-summary" id="detailSummary"></div>
                    </div>

                    <div class="filter-form" style="margin-top:20px">
                        <div class="filter-group" style="min-width:220px">
                            <label>定位数据源</label>
                            <select id="detailResolveSource"></select>
                        </div>
                        <div class="filter-group" style="padding-bottom:1px">
                            <label>&nbsp;</label>
                            <div class="detail-resolve-actions" style="display:flex;flex-wrap:wrap;gap:8px">
                                <button class="btn btn-primary" id="detailResolveBtn"><i class="fas fa-sync"></i>重新定位全部记录</button>
                                <button class="btn btn-danger" id="detailClearAllBtn" disabled><i class="fas fa-broom"></i>清除订阅&amp;在线记录</button>
                            </div>
                        </div>
                        <div class="filter-group" style="flex:1;min-width:240px">
                            <label>状态</label>
                            <div id="detailResolveStatus" style="font-size:13px;color:#555;padding:6px 0">选择数据源后点击重新定位</div>
                        </div>
                        <div class="filter-group" style="padding-bottom:1px">
                            <label>&nbsp;</label>
                            <button class="btn btn-default" id="detailIgnoreBtn" disabled><i class="fas fa-eye-slash"></i>屏蔽风险筛查</button>
                        </div>
                    </div>

                    <div class="toolbar" style="margin-top:20px;justify-content:flex-start;gap:12px">
                        <span class="toolbar-title">订阅记录 <span class="text-muted" id="detailSubTip" style="font-weight:400;font-size:12px"></span></span>
                        <button class="btn btn-danger" id="detailClearSubBtn"><i class="fas fa-trash"></i>清除记录</button>
                    </div>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th class="col-ip">订阅IP</th>
                                    <th class="col-region">地区</th>
                                    <th>User-Agent</th>
                                    <th class="col-time">最近订阅时间</th>
                                    <th class="col-actions">操作</th>
                                </tr>
                            </thead>
                            <tbody id="detailSubBody"></tbody>
                        </table>
                    </div>

                    <div class="toolbar" style="margin-top:20px;justify-content:flex-start;gap:12px">
                        <span class="toolbar-title">在线记录 <span class="text-muted" id="detailAliveTip" style="font-weight:400;font-size:12px"></span></span>
                        <button class="btn btn-danger" id="detailClearAliveBtn"><i class="fas fa-trash"></i>清除记录</button>
                    </div>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th class="col-ip">IP</th>
                                    <th class="col-region">地区</th>
                                    <th>上报节点</th>
                                    <th class="col-time">最近在线时间</th>
                                    <th class="col-actions">操作</th>
                                </tr>
                            </thead>
                            <tbody id="detailAliveBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div id="tabRules" class="tab-content">
                <div class="toolbar">
                    <span class="toolbar-title">替换规则 <span class="text-muted" style="font-weight:400;font-size:12px">按 sort 优先级，取第一条匹配；白名单规则匹配后跳过该服务器</span></span>
                    <div style="display:flex;gap:8px">
                        <button class="btn btn-default btn-sm" id="testRuleBtn"><i class="fas fa-vial"></i>模拟匹配</button>
                        <button class="btn btn-primary btn-sm" id="addRuleBtn"><i class="fas fa-plus"></i>添加规则</button>
                    </div>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th style="width:70px">排序</th>
                                <th>备注</th>
                                <th>匹配条件</th>
                                <th>替换结果</th>
                                <th style="width:80px">状态</th>
                                <th class="col-actions">操作</th>
                            </tr>
                        </thead>
                        <tbody id="rulesBody">
                            <tr><td colspan="6"><div class="loading"><i class="fas fa-spinner"></i><p>加载中...</p></div></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="tabRisk" class="tab-content">
                <div class="toolbar">
                    <span class="toolbar-title">风险筛查</span>
                    <div style="display:flex;gap:8px">
                        <button class="btn btn-primary btn-sm" id="riskSearchBtn"><i class="fas fa-search"></i>筛查</button>
                        <button class="btn btn-default btn-sm" id="riskIgnoreBtn"><i class="fas fa-user-slash"></i>忽略用户</button>
                        <button class="btn btn-default btn-sm" id="riskDefinitionBtn"><i class="fas fa-cog"></i>风险定义</button>
                    </div>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th style="width:80px">User ID</th>
                                <th class="risk-sortable" data-sort="risk_count">风险类型 <i class="fas fa-sort"></i></th>
                                <th class="risk-sortable" data-sort="sub_region_count">订阅省份 <i class="fas fa-sort"></i></th>
                                <th class="risk-sortable" data-sort="ua_count">UA种类 <i class="fas fa-sort"></i></th>
                                <th class="risk-sortable" data-sort="alive_province_count">在线省份 <i class="fas fa-sort"></i></th>
                            </tr>
                        </thead>
                        <tbody id="riskBody">
                            <tr><td colspan="5"><div class="empty-state"><i class="fas fa-shield-alt"></i><p>点击"筛查"开始分析</p></div></td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="pagination" id="riskPagination" style="display:none">
                    <div class="pagination-info"><span id="riskTotalInfo">共 0 条</span></div>
                    <div class="pagination-controls">
                        <button class="btn btn-default btn-sm" id="riskPrevPage" disabled><i class="fas fa-chevron-left"></i></button>
                        <span id="riskPageInfo">0/0</span>
                        <button class="btn btn-default btn-sm" id="riskNextPage" disabled><i class="fas fa-chevron-right"></i></button>
                    </div>
                </div>
            </div>

            <div id="tabSettings" class="tab-content">
                <div class="toolbar">
                    <span class="toolbar-title">IP 查询接口</span>
                </div>
                <div class="filter-form">
                    <div class="filter-group" style="flex:1;min-width:320px">
                        <label>接口地址</label>
                        <input type="text" id="settingIpLookup" placeholder="https://iplark.com/">
                    </div>
                </div>
                <p class="text-muted" style="font-size:12px;margin:-4px 0 24px">
                    支持 <code>{ip}</code> 占位符，例如 <code>https://iplark.com/{ip}</code>；不写占位符时按「接口地址 + IP」拼接。
                </p>

                <div class="toolbar">
                    <span class="toolbar-title">IP 归属地来源</span>
                </div>
                <div class="filter-form">
                    <div class="filter-group" style="min-width:260px">
                        <label>IPv4</label>
                        <div class="risk-types">
                            <label class="risk-type"><input type="radio" name="settingSourceV4" value="local" checked> 本地 IP 库</label>
                            <label class="risk-type"><input type="radio" name="settingSourceV4" value="online"> 在线接口</label>
                        </div>
                    </div>
                    <div class="filter-group" style="min-width:260px">
                        <label>IPv6</label>
                        <div class="risk-types">
                            <label class="risk-type"><input type="radio" name="settingSourceV6" value="local" checked> 本地 IP 库</label>
                            <label class="risk-type"><input type="radio" name="settingSourceV6" value="online"> 在线接口</label>
                        </div>
                    </div>
                </div>
                <p class="text-muted" style="font-size:12px;margin:-4px 0 16px">
                    选择「在线接口」时优先调用下方接口，全部失败后回退本地 IP 库（单用户重新定位除外）。
                </p>

                <div class="filter-form">
                    <div class="filter-group" style="flex:1;min-width:340px">
                        <label>IPv4 库路径</label>
                        <input type="text" id="settingIpDbV4" placeholder="留空使用程序目录下的 ipdata.xdb">
                    </div>
                    <div class="filter-group" style="flex:1;min-width:340px">
                        <label>IPv6 库路径</label>
                        <input type="text" id="settingIpDbV6" placeholder="留空使用 ipdata6.xdb，可留空">
                    </div>
                </div>
                <p class="text-muted" style="font-size:12px;margin:-4px 0 16px">
                    留空时使用程序目录下的 ipdata.xdb / ipdata6.xdb；相对路径按项目根目录解析。
                </p>

                <div class="filter-form">
                    <div class="filter-group" style="flex:1;min-width:340px">
                        <label>IPv4 字段映射</label>
                        <input type="text" id="settingIpDbMapV4" placeholder="国家|省份|城市|ISP">
                    </div>
                    <div class="filter-group" style="flex:1;min-width:340px">
                        <label>IPv6 字段映射</label>
                        <input type="text" id="settingIpDbMapV6" placeholder="国家|省份|城市|ISP">
                    </div>
                </div>
                <p class="text-muted" style="font-size:12px;margin:-4px 0 24px">
                    IP库字段位置，默认为 <code>国家|省份|城市|ISP</code>
                </p>

                <div class="toolbar">
                    <span class="toolbar-title">在线查询接口 <span class="text-muted" style="font-weight:400;font-size:12px">按顺序尝试，失败自动切换下一个</span></span>
                </div>
                <div id="providerList" class="provider-list"></div>

                <div class="filter-form" style="margin-top:12px">
                    <div class="filter-group" style="min-width:240px">
                        <label>测试 IP</label>
                        <input type="text" id="testIpInput" placeholder="例如 114.114.114.114">
                    </div>
                    <div class="filter-group" style="padding-bottom:1px">
                        <label>&nbsp;</label>
                        <button class="btn btn-default" id="testIpBtn"><i class="fas fa-vial"></i>测试</button>
                    </div>
                    <div class="filter-group" style="flex:1;min-width:240px">
                        <label>解析结果</label>
                        <div id="testIpResult" style="font-size:13px;color:#555;padding:6px 0">-</div>
                    </div>
                </div>
                <p class="text-muted" style="font-size:12px;margin:-4px 0 24px">
                    保存后对订阅日志、在线记录、订单、工单提醒、用户详情、重建缓存全部生效。
                </p>

                <div class="toolbar">
                    <span class="toolbar-title">数据维护</span>
                </div>
                <div class="filter-form">
                    <div class="filter-group">
                        <label>重建缓存</label>
                        <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
                            <button class="btn btn-primary" id="rebuildBtnV4"><i class="fas fa-sync"></i>重建 IPv4</button>
                            <button class="btn btn-primary" id="rebuildBtnV6"><i class="fas fa-sync"></i>重建 IPv6</button>
                            <span id="rebuildStatus" class="text-muted" style="font-size:13px">重新解析订阅记录和在线记录中的 IP 国家 / 地区 / 省市 / 运营商</span>
                        </div>
                    </div>
                </div>

                <div style="margin-top:24px;display:flex;gap:8px">
                    <button class="btn btn-primary" id="saveSettingsBtn"><i class="fas fa-save"></i>保存设置</button>
                    <button class="btn btn-default" id="resetSettingsBtn"><i class="fas fa-undo"></i>恢复默认</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="ruleModal">
    <div class="modal">
        <div class="modal-header">
            <h3 id="ruleModalTitle">添加规则</h3>
            <span class="modal-close" onclick="closeRuleModal()">&times;</span>
        </div>
        <div class="modal-body">
            <input type="hidden" id="ruleId">
            <div class="rule-form-error" id="ruleFormError"></div>
            <div class="form-row">
                <label>备注 <span class="text-muted">*</span> <span class="rule-help-icon" data-help="remark">?</span></label>
                <input type="text" id="ruleRemark">
            </div>
            <div class="form-row">
                <label>排序 <span class="text-muted">*</span> <span class="rule-help-icon" data-help="sort">?</span></label>
                <input type="number" id="ruleSort" value="0" min="0">
            </div>
            <div class="form-row">
                <label>匹配 User ID <span class="rule-help-icon" data-help="user_id">?</span></label>
                <input type="text" id="ruleUserId">
            </div>
            <div class="form-row">
                <label>匹配 User-Agent <span class="rule-help-icon" data-help="user_agent">?</span></label>
                <input type="text" id="ruleUserAgent">
            </div>
            <div class="form-inline">
                <div class="form-row">
                    <label>匹配 国家 <span class="rule-help-icon" data-help="country">?</span></label>
                    <input type="text" id="ruleCountry" list="ruleCountryOptions">
                    <datalist id="ruleCountryOptions"></datalist>
                </div>
                <div class="form-row">
                    <label>匹配 省份 <span class="rule-help-icon" data-help="region">?</span></label>
                    <input type="text" id="ruleRegion" list="ruleRegionOptions">
                    <datalist id="ruleRegionOptions"></datalist>
                </div>
            </div>
            <div class="form-inline">
                <div class="form-row">
                    <label>匹配 城市 <span class="rule-help-icon" data-help="city">?</span></label>
                    <input type="text" id="ruleCity" list="ruleCityOptions">
                    <datalist id="ruleCityOptions"></datalist>
                </div>
                <div class="form-row">
                    <label>匹配 运营商 <span class="rule-help-icon" data-help="isp">?</span></label>
                    <input type="text" id="ruleIsp" list="ruleIspOptions">
                    <datalist id="ruleIspOptions"></datalist>
                </div>
            </div>
            <div class="form-row">
                <label>匹配 IP / IP段 <span class="rule-help-icon" data-help="ip_cidr">?</span></label>
                <input type="text" id="ruleIpCidr">
            </div>
            <div class="form-row" id="ruleOriginalHostRow">
                <label>原 Host <span class="rule-help-icon" data-help="original_host">?</span></label>
                <input type="text" id="ruleOriginalHost">
            </div>
            <div id="ruleReplaceFields">
                <div class="form-row">
                    <label>替换 Host <span class="text-muted">*</span> <span class="rule-help-icon" data-help="replace_host">?</span></label>
                    <input type="text" id="ruleReplaceHost">
                </div>
                <div class="form-row">
                    <label>替换端口 <span class="rule-help-icon" data-help="replace_port">?</span></label>
                    <input type="number" id="ruleReplacePort" min="1" max="65535">
                </div>
            </div>
            <div class="form-row">
                <label>类型 <span class="rule-help-icon" data-help="type">?</span></label>
                <select id="ruleType">
                    <option value="0">替换 Host</option>
                    <option value="1">白名单（跳过替换）</option>
                </select>
            </div>
            <div class="form-row">
                <label>状态 <span class="rule-help-icon" data-help="enable">?</span></label>
                <select id="ruleEnable">
                    <option value="1">启用</option>
                    <option value="0">禁用</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-default" onclick="closeRuleModal()">取消</button>
            <button class="btn btn-primary" id="saveRuleBtn">保存</button>
        </div>
    </div>
</div>

<div class="modal-overlay" id="ruleTestModal">
    <div class="modal">
        <div class="modal-header">
            <h3>模拟匹配</h3>
            <span class="modal-close" onclick="closeRuleTestModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div class="rule-form-error" id="ruleTestError"></div>
            <div class="form-inline">
                <div class="form-row">
                    <label>User ID</label>
                    <input type="text" id="testUserId" placeholder="例如：123">
                </div>
                <div class="form-row">
                    <label>User-Agent</label>
                    <input type="text" id="testUserAgent" placeholder="例如：ClashMeta">
                </div>
            </div>
            <div class="form-inline">
                <div class="form-row">
                    <label>国家</label>
                    <input type="text" id="testCountry" placeholder="例如：中国">
                </div>
                <div class="form-row">
                    <label>省份</label>
                    <input type="text" id="testRegion" placeholder="例如：广东">
                </div>
            </div>
            <div class="form-inline">
                <div class="form-row">
                    <label>城市</label>
                    <input type="text" id="testCity" placeholder="例如：深圳">
                </div>
                <div class="form-row">
                    <label>运营商</label>
                    <input type="text" id="testIsp" placeholder="例如：电信">
                </div>
            </div>
            <div class="form-inline">
                <div class="form-row">
                    <label>IP</label>
                    <input type="text" id="testIp" placeholder="例如：1.2.3.4">
                </div>
            </div>
            <div class="form-inline">
                <div class="form-row">
                    <label>原 Host <span class="text-muted">*</span></label>
                    <input type="text" id="testHost" placeholder="例如：sg.example.com">
                </div>
                <div class="form-row">
                    <label>原端口</label>
                    <input type="number" id="testPort" placeholder="例如：443" min="1" max="65535">
                </div>
            </div>
            <div class="rule-test-result" id="ruleTestResult">填写条件后点击「开始模拟」</div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-default" onclick="closeRuleTestModal()">关闭</button>
            <button class="btn btn-primary" id="runRuleTestBtn">开始模拟</button>
        </div>
    </div>
</div>

<div class="modal-overlay" id="riskRuleModal">
    <div class="modal" style="width: 900px;">
        <div class="modal-header">
            <h3>风险定义</h3>
            <span class="modal-close" onclick="closeRiskRuleModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div class="toolbar">
                <span class="toolbar-title">规则列表 <span class="text-muted" style="font-weight:400;font-size:12px">颜色用于区分风险等级</span></span>
                <button class="btn btn-default btn-sm" id="addRiskRuleBtn"><i class="fas fa-plus"></i>添加规则</button>
            </div>
            <div id="riskRuleList" class="risk-rule-list"></div>
            <p class="text-muted" style="font-size:12px;margin:12px 0 0">
                点击「编辑」配置条件组；「启用」控制该规则是否参与筛查，规则内的「TG 通知」控制该规则是否推送。保存后统一生效。
            </p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-default" onclick="closeRiskRuleModal()">取消</button>
            <button class="btn btn-primary" id="riskRuleSaveBtn"><i class="fas fa-save"></i>保存</button>
        </div>
    </div>
</div>

<div class="modal-overlay" id="riskRuleEditModal" style="z-index: 1100;">
    <div class="modal" style="width: 900px;">
        <div class="modal-header">
            <h3 id="riskEditorTitle">编辑规则</h3>
            <span class="modal-close" onclick="cancelRiskEditor()">&times;</span>
        </div>
        <div class="modal-body">
            <div class="risk-rule-head" style="margin-bottom: 12px;">
                <input type="text" id="riskEditorName" class="rr-name" maxlength="20" placeholder="风险名称">
                <select id="riskEditorColor" class="rr-color">
                    <option value="red">红色</option>
                    <option value="orange">橙色</option>
                    <option value="yellow">黄色</option>
                </select>
                <label class="risk-type"><input type="checkbox" id="riskEditorEnabled"> 启用</label>
                <label class="risk-type"><input type="checkbox" id="riskEditorNotify"> TG 通知</label>
                <span class="rr-match-label">组间</span>
                <select id="riskEditorMatch" class="rr-match">
                    <option value="all">全部满足</option>
                    <option value="any">任一满足</option>
                </select>
            </div>
            <div id="riskEditorGroups" class="rr-groups"></div>
            <button class="btn btn-default btn-sm" id="riskEditorAddGroup" style="margin-top: 8px;">
                <i class="fas fa-plus"></i>添加条件组
            </button>
            <p class="text-muted" style="font-size: 12px; margin: 12px 0 0;">
                「组间」决定多个条件组之间是全部满足还是任一满足；每组内的「组内」决定该组条件之间是全部满足还是任一满足。
                例如 A 且（B 或 C）：组间选全部满足，组 1 放 A，组 2 选任一满足并放 B、C。
            </p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-default" onclick="cancelRiskEditor()">取消</button>
            <button class="btn btn-primary" id="riskEditorConfirmBtn"><i class="fas fa-check"></i>确定</button>
        </div>
    </div>
</div>

<div class="modal-overlay" id="riskIgnoreModal" style="z-index: 1050;">
    <div class="modal" style="width: 720px;">
        <div class="modal-header">
            <h3>忽略用户</h3>
            <span class="modal-close" onclick="closeRiskIgnoreModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div class="toolbar">
                <span class="toolbar-title">已忽略 <span class="text-muted" id="ignoreTotalInfo" style="font-weight:400;font-size:12px">共 0 人</span></span>
                <button class="btn btn-default btn-sm" id="restoreAllIgnoreBtn"><i class="fas fa-rotate-left"></i>全部恢复</button>
            </div>
            <div class="table-wrapper" style="max-height: 420px; overflow: auto;">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 120px;">User ID</th>
                            <th>邮箱</th>
                            <th style="width: 100px;">操作</th>
                        </tr>
                    </thead>
                    <tbody id="ignoreBody"></tbody>
                </table>
            </div>
            <div class="pagination" id="ignorePagination" style="display:none">
                <div class="pagination-info"><span id="ignorePageInfo"></span></div>
                <div class="pagination-controls">
                    <button class="btn btn-default btn-sm" id="ignorePrevPage"><i class="fas fa-chevron-left"></i></button>
                    <span id="ignorePageNum">0/0</span>
                    <button class="btn btn-default btn-sm" id="ignoreNextPage"><i class="fas fa-chevron-right"></i></button>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-default" onclick="closeRiskIgnoreModal()">关闭</button>
        </div>
    </div>
</div>

<div class="modal-overlay" id="detailOrdersModal">
    <div class="modal" style="width: 860px;">
        <div class="modal-header">
            <h3>用户订单 <span class="text-muted" id="detailOrderTip" style="font-weight:400;font-size:12px"></span></h3>
            <span class="modal-close" onclick="closeDetailModal('detailOrdersModal')">&times;</span>
        </div>
        <div class="modal-body">
            <div id="detailOrders"></div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="detailInvitesModal">
    <div class="modal" style="width: 640px;">
        <div class="modal-header">
            <h3>已邀请用户 <span class="text-muted" id="detailInvitesTip" style="font-weight:400;font-size:12px"></span></h3>
            <span class="modal-close" onclick="closeDetailModal('detailInvitesModal')">&times;</span>
        </div>
        <div class="modal-body">
            <div id="detailInvites"></div>
        </div>
    </div>
</div>

<script>
var securePath = '{{$secure_path}}';
var apiBase = '/api/v1/' + securePath;

var authToken = window.localStorage.getItem('admin_authorization');
if (!authToken) {
    window.location.replace('/' + securePath + '#/login');
    throw new Error('redirect to admin login');
}

function displayRuleValue(val) {
    if (!val) return '<span class="text-muted">-</span>';
    if (val.startsWith('NOT:')) return '<span class="text-danger">NOT:</span> ' + escapeHtml(val.substring(4));
    return escapeHtml(val);
}

function firstApiError(body, fallback) {
    if (body && body.errors) {
        for (var key in body.errors) {
            if (body.errors[key] && body.errors[key].length) {
                return body.errors[key][0];
            }
        }
    }
    if (body && body.message) return body.message;
    return fallback || '请求失败';
}

function apiFetch(url, options) {
    options = options || {};
    options.headers = options.headers || {};
    options.headers['authorization'] = authToken;
    return fetch(url, options);
}

// =========== Distribution ===========
var distributionState = { range: '1h', provider: 'all', data: null, chart: null };
var chinaMapPromise = null;

function providerLabel(provider) {
    var labels = { telecom: '电信', unicom: '联通', mobile: '移动', cable: '广电', edu: '教育网', other: '其他', lan: '局域网' };
    return labels[provider] || provider;
}

var mainlandProvinceNames = [
    '北京', '天津', '河北', '山西', '内蒙古', '辽宁', '吉林', '黑龙江',
    '上海', '江苏', '浙江', '安徽', '福建', '江西', '山东', '河南',
    '湖北', '湖南', '广东', '广西', '海南', '重庆', '四川', '贵州',
    '云南', '西藏', '陕西', '甘肃', '青海', '宁夏', '新疆'
];

function shortProvinceName(name) {
    var aliases = {
        '内蒙古自治区': '内蒙古',
        '广西壮族自治区': '广西',
        '西藏自治区': '西藏',
        '宁夏回族自治区': '宁夏',
        '新疆维吾尔自治区': '新疆',
        '香港特别行政区': '香港',
        '澳门特别行政区': '澳门'
    };
    if (aliases[name]) return aliases[name];
    if (!name) return '';
    return name.replace(/(省|市)$/, '');
}

function polygonBBoxArea(polygon) {
    var minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
    (function walk(coords) {
        if (typeof coords[0] === 'number') {
            var x = coords[0], y = coords[1];
            if (x < minX) minX = x;
            if (y < minY) minY = y;
            if (x > maxX) maxX = x;
            if (y > maxY) maxY = y;
            return;
        }
        for (var i = 0; i < coords.length; i++) walk(coords[i]);
    })(polygon);
    return Math.max(0, maxX - minX) * Math.max(0, maxY - minY);
}

// 海南要素包含 133 个多边形（含南海岛礁），只保留面积最大的主岛
function keepMainIsland(feature) {
    var geometry = feature.geometry;
    if (!geometry || geometry.type !== 'MultiPolygon' || !geometry.coordinates || !geometry.coordinates.length) return;
    var best = 0, bestArea = -1;
    for (var i = 0; i < geometry.coordinates.length; i++) {
        var area = polygonBBoxArea(geometry.coordinates[i]);
        if (area > bestArea) {
            bestArea = area;
            best = i;
        }
    }
    geometry.coordinates = [geometry.coordinates[best]];
}

function ensureChinaMap() {
    if (chinaMapPromise) return chinaMapPromise;
    if (typeof echarts === 'undefined') {
        return Promise.reject(new Error('echarts not loaded'));
    }
    chinaMapPromise = fetch('/assets/admin-theme/vendor/china.json?v={{$version}}')
        .then(function(response) {
            if (!response.ok) throw new Error('map http error');
            return response.json();
        })
        .then(function(geo) {
            geo.features = (geo.features || []).filter(function(feature) {
                if (!feature.properties || !feature.properties.name) {
                    return false;
                }
                var name = shortProvinceName(feature.properties.name);
                if (mainlandProvinceNames.indexOf(name) === -1) {
                    return false;
                }
                feature.properties.name = name;
                if (name === '海南') {
                    keepMainIsland(feature);
                }
                return true;
            });
            // 不使用 'china' 作为地图名，避免 ECharts 自动注入内置的“南海诸岛”小图
            echarts.registerMap('china-mainland', geo);
            return geo;
        })
        .catch(function(error) {
            chinaMapPromise = null;
            throw error;
        });
    return chinaMapPromise;
}

function setDistributionActive(selector, attr, value) {
    document.querySelectorAll(selector + ' .btn').forEach(function(btn) {
        btn.classList.toggle('active', btn.getAttribute(attr) === value);
    });
}

function renderProvinceRank(rank) {
    var box = document.getElementById('provinceRank');
    if (!rank.length) {
        box.innerHTML = '<div class="empty-state"><i class="fas fa-inbox"></i><p>暂无数据</p></div>';
        return;
    }
    var html = '';
    rank.forEach(function(item) {
        html += '<div class="province-rank-item">'
            + '<span class="name">' + item.name + '</span>'
            + '<span class="count">' + item.total + '</span>'
            + '</div>';
    });
    box.innerHTML = html;
}

function renderChinaMap(rank) {
    var chart = distributionState.chart;
    if (!chart) {
        var mapElement = document.getElementById('chinaMap');
        mapElement.innerHTML = '';
        chart = echarts.init(mapElement);
        distributionState.chart = chart;
    }
    var max = Math.max.apply(null, [1].concat(rank.map(function(item) { return item.total; })));
    chart.setOption({
        tooltip: {
            trigger: 'item',
            formatter: function(params) {
                return params.name + '<br/>' + (params.value || 0) + ' 用户';
            }
        },
        visualMap: {
            min: 0,
            max: max,
            left: 'left',
            bottom: 20,
            text: ['高', '低'],
            calculable: true,
            inRange: { color: ['#e6f7ff', '#1890ff'] }
        },
        series: [{
            name: '在线分布',
            type: 'map',
            map: 'china-mainland',
            roam: false,
            layoutCenter: ['50%', '50%'],
            layoutSize: '110%',
            aspectScale: 0.75,
            label: { show: false },
            emphasis: { label: { show: true } },
            data: rank.map(function(item) {
                return { name: item.name, value: item.total };
            })
        }]
    }, true);
    setTimeout(function() { chart.resize(); }, 0);
}

function renderDistribution() {
    var data = distributionState.data;
    if (!data) return;
    var provider = distributionState.provider;
    var providers = data.providers || {};
    var regions = data.regions || [];
    var selectedTotal = provider === 'all' ? (data.total || 0) : (providers[provider] || 0);
    document.getElementById('distTotal').textContent = selectedTotal;
    document.getElementById('distTotalLabel').textContent = provider === 'all' ? '去重用户' : '去重用户 · ' + providerLabel(provider);
    document.getElementById('distTelecom').textContent = providers.telecom || 0;
    document.getElementById('distUnicom').textContent = providers.unicom || 0;
    document.getElementById('distMobile').textContent = providers.mobile || 0;
    document.getElementById('distCable').textContent = providers.cable || 0;
    document.getElementById('distEdu').textContent = providers.edu || 0;
    document.getElementById('distOther').textContent = providers.other || 0;

    var rank = regions.map(function(item) {
        return {
            name: item.name,
            total: provider === 'all' ? (item.total || 0) : (item[provider] || 0)
        };
    }).filter(function(item) {
        return item.total > 0;
    }).sort(function(a, b) {
        return b.total - a.total;
    });

    document.getElementById('distProvinces').textContent = rank.length;
    renderProvinceRank(rank);

    ensureChinaMap().then(function() {
        renderChinaMap(rank);
    }).catch(function() {
        var mapBox = document.getElementById('chinaMap');
        mapBox.innerHTML = '<div class="error-state"><i class="fas fa-exclamation-triangle"></i><p>地图加载失败，请查看右侧省份排行</p></div>';
    });
}

function loadDistribution() {
    var rankBox = document.getElementById('provinceRank');
    rankBox.innerHTML = '<div class="empty-state"><i class="fas fa-spinner"></i><p>加载中...</p></div>';
    apiFetch(apiBase + '/user_portrait/distribution?range=' + encodeURIComponent(distributionState.range))
        .then(function(response) { return response.json(); })
        .then(function(result) {
            distributionState.data = result.data || { total: 0, providers: {}, regions: [] };
            renderDistribution();
        })
        .catch(function() {
            rankBox.innerHTML = '<div class="error-state"><i class="fas fa-exclamation-triangle"></i><p>加载失败</p></div>';
        });
}

document.querySelectorAll('#distributionRangeGroup .btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        distributionState.range = this.getAttribute('data-range');
        setDistributionActive('#distributionRangeGroup', 'data-range', distributionState.range);
        loadDistribution();
    });
});

document.querySelectorAll('#distributionProviderGroup .btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        distributionState.provider = this.getAttribute('data-provider');
        setDistributionActive('#distributionProviderGroup', 'data-provider', distributionState.provider);
        renderDistribution();
    });
});

var cleanupDaysInput = document.getElementById('cleanupDays');
var savedCleanupDays = window.localStorage.getItem('user_portrait_cleanup_days');
if (savedCleanupDays) {
    cleanupDaysInput.value = savedCleanupDays;
}
cleanupDaysInput.addEventListener('change', function() {
    window.localStorage.setItem('user_portrait_cleanup_days', this.value);
});

document.getElementById('cleanupHistoryBtn').addEventListener('click', function() {
    var days = parseInt(cleanupDaysInput.value, 10);
    if (!days || days < 1) {
        alert('请输入大于 0 的天数');
        return;
    }
    if (days > 3650) {
        alert('天数不能超过 3650');
        return;
    }
    if (!confirm('确认清理 ' + days + ' 天前的在线分布历史数据？此操作不可恢复。')) {
        return;
    }
    apiFetch(apiBase + '/user_portrait/distributionClear', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ days: days })
    }).then(function(response) { return response.json(); })
        .then(function(result) {
            alert('已清理 ' + (result.count || 0) + ' 条历史记录');
            loadDistribution();
        })
        .catch(function() {
            alert('清理失败');
        });
});

window.addEventListener('resize', function() {
    if (distributionState.chart) {
        distributionState.chart.resize();
    }
});

// =========== Tab switching ===========
document.querySelectorAll('.tab-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.tab-btn').forEach(function(b) { b.classList.remove('active'); });
        document.querySelectorAll('.tab-content').forEach(function(t) { t.classList.remove('active'); });
        this.classList.add('active');
        document.getElementById(this.getAttribute('data-tab')).classList.add('active');
    });
});

// =========== Log state & functions ===========
var state = { current: 1, pageSize: 10, sort: 'created_at', sortType: 'DESC', filters: {}, total: 0 };
var logRequestId = 0;
var filterDebounceTimer = null;
var filterControlMap = {
    user_id: 'filterUserId',
    user_agent: 'filterUserAgent',
    ip: 'filterIp',
    country_group: 'filterCountry',
    area: 'filterRegion',
    ip_city: 'filterCity',
    ip_isp: 'filterIsp',
    date_range: 'filterDateRange'
};
var filterLabels = {
    user_id: 'User ID',
    user_agent: 'UA',
    ip: 'IP',
    country_group: '国家',
    area: '地区',
    ip_city: '城市',
    ip_isp: '运营商',
    date_range: '时间'
};
var dateRangeLabels = { today: '今天', '7d': '近7天', '30d': '近30天' };
var countryGroupLabels = { mainland: '中国大陆', other: '其他' };
var filterOptionsData = { mainland_regions: [], other_regions: [] };
var aliveFilterOptionsData = { mainland_regions: [], other_regions: [] };
var aliveNodeOptions = [];
var areaLabelMap = {};

var ipLookupBase = @json($ip_lookup_url ?? 'https://iplark.com/');
var defaultIpLookup = 'https://iplark.com/';

function ipLookupUrl(ip) {
    var base = (ipLookupBase || defaultIpLookup).trim();
    if (base.indexOf('{ip}') !== -1) {
        return base.replace('{ip}', encodeURIComponent(ip));
    }
    return base.replace(/\/+$/, '') + '/' + encodeURIComponent(ip);
}

function escapeHtml(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function(ch) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
    });
}

function syncUrlFromState() {
    var params = new URLSearchParams();
    params.set('current', state.current);
    params.set('pageSize', state.pageSize);
    params.set('sort', state.sort);
    params.set('sort_type', state.sortType);
    Object.keys(state.filters || {}).forEach(function(key) {
        if (state.filters[key]) params.set(key, state.filters[key]);
    });
    var query = params.toString();
    window.history.replaceState(null, '', window.location.pathname + (query ? '?' + query : ''));
}

function restoreStateFromUrl() {
    var params = new URLSearchParams(window.location.search);
    var detailMode = params.get('tab') === 'detail';
    ['user_id', 'user_agent', 'ip', 'ip_city', 'ip_isp', 'date_range'].forEach(function(key) {
        if (detailMode && key === 'user_id') return;
        var value = params.get(key);
        if (value) {
            var control = document.getElementById(filterControlMap[key]);
            if (control) control.value = value;
        }
    });

    var countryGroup = params.get('country_group') || '';
    var area = params.get('area') || '';
    if (!countryGroup) {
        var oldCountry = params.get('ip_country') || '';
        var oldRegion = params.get('ip_region') || '';
        if (oldCountry === '中国') {
            if (['香港', '澳门', '台湾'].indexOf(oldRegion) !== -1) {
                countryGroup = 'other';
                area = 'region:' + oldRegion;
            } else {
                countryGroup = 'mainland';
                area = oldRegion;
            }
        } else if (oldCountry) {
            countryGroup = 'other';
            area = 'country:' + oldCountry;
        } else if (oldRegion) {
            if (['香港', '澳门', '台湾'].indexOf(oldRegion) !== -1) {
                countryGroup = 'other';
                area = 'region:' + oldRegion;
            } else {
                countryGroup = 'mainland';
                area = oldRegion;
            }
        }
    }
    document.getElementById('filterCountry').value = countryGroup;
    populateRegionOptions(area);

    var current = parseInt(params.get('current'), 10);
    if (current > 0) state.current = current;
    var pageSize = parseInt(params.get('pageSize'), 10);
    if ([10, 20, 50, 100].indexOf(pageSize) !== -1) {
        state.pageSize = pageSize;
        document.getElementById('pageSizeSelect').value = pageSize;
    }
    var sortWhitelist = ['id', 'user_id', 'ip', 'ip_country', 'ip_region', 'ip_city', 'ip_isp', 'user_agent', 'created_at'];
    var sort = params.get('sort');
    if (sortWhitelist.indexOf(sort) !== -1) state.sort = sort;
    var sortType = params.get('sort_type');
    if (sortType === 'ASC' || sortType === 'DESC') state.sortType = sortType;
    state.filters = buildFilters();
    document.querySelectorAll('th.sortable').forEach(function(th) {
        th.classList.toggle('active', th.getAttribute('data-sort') === state.sort);
    });
}

function renderFilterChips() {
    var box = document.getElementById('filterChips');
    if (!box) return;
    var filters = state.filters || {};
    var keys = Object.keys(filters).filter(function(key) { return filters[key]; });
    if (!keys.length) {
        box.innerHTML = '';
        return;
    }
    var html = '';
    keys.forEach(function(key) {
        var value = filters[key];
        if (key === 'date_range') {
            value = dateRangeLabels[value] || value;
        } else if (key === 'country_group') {
            value = countryGroupLabels[value] || value;
        } else if (key === 'area') {
            value = areaLabelMap[value] || value.replace(/^(country|region):/, '');
        }
        html += '<span class="filter-chip">'
            + escapeHtml((filterLabels[key] || key) + ': ' + value)
            + '<span class="remove" data-key="' + escapeHtml(key) + '">&times;</span>'
            + '</span>';
    });
    html += '<span class="filter-chip clear-all" id="clearAllFilters">清空全部</span>';
    box.innerHTML = html;
}

function scheduleLogSearch() {
    clearTimeout(filterDebounceTimer);
    filterDebounceTimer = setTimeout(searchLogs, 500);
}

function fmtTime(ts) {
    if (!ts) return '-';
    var d = new Date(typeof ts === 'number' ? ts * 1000 : ts);
    if (isNaN(d.getTime())) return '-';
    var pad = function(n) { return n < 10 ? '0' + n : n; };
    return d.getFullYear() + '-' + pad(d.getMonth()+1) + '-' + pad(d.getDate())
        + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
}

function truncate(str, len) {
    if (!str) return '-';
    return str.length > len ? str.substring(0, len) + '...' : str;
}

function fmtTraffic(bytes) {
    bytes = Number(bytes) || 0;
    if (bytes <= 0) return '0 B';
    var units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
    var i = 0;
    while (bytes >= 1024 && i < units.length - 1) {
        bytes /= 1024;
        i++;
    }
    return (i === 0 ? Math.round(bytes) : bytes.toFixed(2)) + ' ' + units[i];
}

function fmtMoney(cents) {
    return '¥' + ((Number(cents) || 0) / 100).toFixed(2);
}

var detailOrderStatus = {
    0: { text: '待支付', cls: 's0' },
    1: { text: '开通中', cls: 's1' },
    2: { text: '已取消', cls: 's2' },
    3: { text: '已完成', cls: 's3' },
    4: { text: '已折抵', cls: 's4' }
};

var detailPeriodLabels = {
    month_price: '月付',
    quarter_price: '季付',
    half_year_price: '半年付',
    year_price: '年付',
    two_year_price: '两年付',
    three_year_price: '三年付',
    onetime_price: '一次性',
    reset_price: '流量重置包'
};

function detailUserLink(id) {
    if (!id) return '-';
    return '<a class="detail-user-link" href="javascript:void(0)" title="查看用户详情" onclick="jumpDetail(' + parseInt(id, 10) + ')">ID ' + parseInt(id, 10) + '</a>';
}

function ipWithLocation(ip, info) {
    if (!ip) return '-';
    var location = regionSubText(info);
    return escapeHtml(ip)
        + '<a class="ip-lookup" href="' + escapeHtml(ipLookupUrl(ip)) + '" target="_blank" rel="noopener noreferrer" title="查询此 IP"><i class="fas fa-search"></i></a>'
        + (location ? '<span class="ip-loc">' + escapeHtml(location) + '</span>' : '');
}

function jumpDetail(userId) {
    closeDetailModal('detailOrdersModal');
    closeDetailModal('detailInvitesModal');
    var input = document.getElementById('detailUserId');
    input.value = userId;
    searchDetail();
    var anchor = document.getElementById('detailResult');
    if (anchor) anchor.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function openDetailModal(id) {
    var modal = document.getElementById(id);
    if (modal) modal.classList.add('show');
}

function closeDetailModal(id) {
    var modal = document.getElementById(id);
    if (modal) modal.classList.remove('show');
}

function renderDetailOrders(data) {
    var orders = data.orders || [];
    var total = parseInt(data.order_total, 10) || orders.length;
    var tip = document.getElementById('detailOrderTip');
    tip.textContent = total > orders.length ? '仅显示最近 ' + orders.length + ' 条，共 ' + total + ' 条' : '共 ' + total + ' 条';
    document.getElementById('detailOrdersCount').textContent = total;
    var box = document.getElementById('detailOrders');
    if (!orders.length) {
        box.innerHTML = '<div class="detail-empty">暂无订单</div>';
        return;
    }
    var rows = orders.map(function(order) {
        var status = detailOrderStatus[order.status] || { text: String(order.status), cls: '' };
        var amount = order.total_amount == null ? '-' : fmtMoney(order.total_amount);
        var tradeNo = escapeHtml(order.trade_no || order.id || '-');
        return '<tr>'
            + '<td data-label="订单号" class="order-trade-no">' + tradeNo + '</td>'
            + '<td data-label="套餐">' + escapeHtml(order.plan_name || (order.plan_id ? '套餐#' + order.plan_id : '-')) + '</td>'
            + '<td data-label="周期">' + escapeHtml(detailPeriodLabels[order.period] || order.period || '-') + '</td>'
            + '<td data-label="金额">' + amount + '</td>'
            + '<td data-label="状态"><span class="order-status ' + status.cls + '">' + escapeHtml(status.text) + '</span></td>'
            + '<td class="col-time" data-label="创建时间">' + fmtTime(order.created_at) + '</td>'
            + '</tr>';
    }).join('');
    box.innerHTML = '<div class="table-wrapper detail-modal-table"><table class="detail-orders-table"><thead><tr>'
        + '<th>订单号</th><th>套餐</th><th>周期</th><th>金额</th><th>状态</th><th class="col-time">创建时间</th>'
        + '</tr></thead><tbody>' + rows + '</tbody></table></div>';
}

function renderDetailInvites(data) {
    var invitees = data.invitees || [];
    var total = parseInt(data.invitee_total, 10) || invitees.length;
    document.getElementById('detailInvitesCount').textContent = total;
    document.getElementById('detailInvitesTip').textContent = total > invitees.length
        ? '仅显示最近 ' + invitees.length + ' / ' + total + ' 条'
        : '共 ' + total + ' 条';
    var box = document.getElementById('detailInvites');
    if (!invitees.length) {
        box.innerHTML = '<div class="detail-empty">暂无已邀请用户</div>';
        return;
    }
    box.innerHTML = '<div class="invite-list detail-modal-table">' + invitees.map(function(item) {
        return '<div class="invite-row"><span class="invite-id">' + detailUserLink(item.id) + '</span>'
            + '<span>' + escapeHtml(item.email || '-') + '</span>'
            + '<span class="text-muted">注册于 ' + fmtTime(item.created_at) + '</span></div>';
    }).join('') + '</div>';
}

function populateRegionOptions(preserveValue) {
    var country = document.getElementById('filterCountry').value;
    var regionSel = document.getElementById('filterRegion');
    var previous = preserveValue !== undefined ? preserveValue : regionSel.value;
    while (regionSel.options.length) {
        regionSel.remove(0);
    }
    if (!country) {
        regionSel.disabled = true;
        regionSel.add(new Option('请先选择国家', ''));
        return;
    }
    regionSel.disabled = false;
    regionSel.add(new Option('全部', ''));
    var list = country === 'mainland' ? filterOptionsData.mainland_regions : filterOptionsData.other_regions;
    list.forEach(function(item) {
        if (typeof item === 'string') {
            regionSel.add(new Option(item, item));
        } else {
            regionSel.add(new Option(item.label, item.value));
        }
    });
    if (previous) {
        var exists = Array.prototype.some.call(regionSel.options, function(option) {
            return option.value === previous;
        });
        if (!exists) {
            var label = areaLabelMap[previous] || previous.replace(/^(country|region):/, '');
            regionSel.add(new Option(label, previous));
        }
        regionSel.value = previous;
    }
}

function loadFilterOptions() {
    return apiFetch(apiBase + '/user_portrait/getFilterOptions')
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (!res.data) return;
            filterOptionsData = {
                mainland_regions: res.data.mainland_regions || [],
                other_regions: res.data.other_regions || []
            };
            areaLabelMap = {};
            filterOptionsData.mainland_regions.forEach(function(region) {
                areaLabelMap[region] = region;
            });
            filterOptionsData.other_regions.forEach(function(item) {
                areaLabelMap[item.value] = item.label;
            });

            aliveFilterOptionsData = {
                mainland_regions: res.data.alive_mainland_regions || [],
                other_regions: res.data.alive_other_regions || []
            };
            aliveNodeOptions = res.data.nodes || [];
            populateAliveNodeOptions();
            populateAliveRegionOptions();

            populateRegionOptions();
        }).catch(function() {});
}

function buildFilters() {
    var f = {};
    var dateRange = document.getElementById('filterDateRange').value;
    if (dateRange) f.date_range = dateRange;
    var userId = document.getElementById('filterUserId').value.trim();
    if (userId) f.user_id = userId;
    var ua = document.getElementById('filterUserAgent').value.trim();
    if (ua) f.user_agent = ua;
    var ip = document.getElementById('filterIp').value.trim();
    if (ip) f.ip = ip;
    var countryGroup = document.getElementById('filterCountry').value;
    if (countryGroup) f.country_group = countryGroup;
    var area = document.getElementById('filterRegion').value;
    if (countryGroup && area) f.area = area;
    var city = document.getElementById('filterCity').value.trim();
    if (city) f.ip_city = city;
    var isp = document.getElementById('filterIsp').value.trim();
    if (isp) f.ip_isp = isp;
    return f;
}

// =========== Alive log state & functions ===========
var aliveState = { current: 1, pageSize: 10, sort: 'last_seen_at', sortType: 'DESC', filters: {}, total: 0 };
var aliveRequestId = 0;

function populateAliveNodeOptions() {
    var sel = document.getElementById('aliveNode');
    if (!sel) return;
    var current = sel.value;
    sel.innerHTML = '';
    sel.add(new Option('全部', ''));
    aliveNodeOptions.forEach(function(node) {
        sel.add(new Option(node.name || ('节点#' + node.id), String(node.id)));
    });
    if (current) sel.value = current;
}

function populateAliveRegionOptions(previous) {
    var countrySel = document.getElementById('aliveCountry');
    var regionSel = document.getElementById('aliveRegion');
    if (!countrySel || !regionSel) return;
    var country = countrySel.value;
    regionSel.innerHTML = '';
    if (!country) {
        regionSel.disabled = true;
        regionSel.add(new Option('请先选择国家', ''));
        return;
    }
    regionSel.disabled = false;
    regionSel.add(new Option('全部', ''));
    var list = country === 'mainland' ? aliveFilterOptionsData.mainland_regions : aliveFilterOptionsData.other_regions;
    list.forEach(function(item) {
        if (typeof item === 'string') {
            regionSel.add(new Option(item, item));
        } else {
            regionSel.add(new Option(item.label, item.value));
        }
    });
    if (previous) {
        regionSel.value = previous;
    }
}

function buildAliveFilters() {
    var f = {};
    var dateRange = document.getElementById('aliveDateRange').value;
    if (dateRange) f.date_range = dateRange;
    var userId = document.getElementById('aliveUserId').value.trim();
    if (userId) f.user_id = userId;
    var ip = document.getElementById('aliveIp').value.trim();
    if (ip) f.ip = ip;
    var countryGroup = document.getElementById('aliveCountry').value;
    if (countryGroup) f.country_group = countryGroup;
    var area = document.getElementById('aliveRegion').value;
    if (countryGroup && area) f.area = area;
    var city = document.getElementById('aliveCity').value.trim();
    if (city) f.ip_city = city;
    var isp = document.getElementById('aliveIsp').value.trim();
    if (isp) f.ip_isp = isp;
    var nodeId = document.getElementById('aliveNode').value;
    if (nodeId) f.node_id = nodeId;
    var ipKind = document.getElementById('aliveIpKind').value;
    if (ipKind) f.ip_kind = ipKind;
    return f;
}

function loadAliveData() {
    var body = document.getElementById('aliveBody');
    if (!body) return;
    aliveState.filters = buildAliveFilters();
    var requestId = ++aliveRequestId;
    body.innerHTML = '<tr><td colspan="8"><div class="loading"><i class="fas fa-spinner"></i><p>加载中...</p></div></td></tr>';

    var params = new URLSearchParams();
    params.set('current', aliveState.current);
    params.set('pageSize', aliveState.pageSize);
    params.set('sort', aliveState.sort);
    params.set('sort_type', aliveState.sortType);
    Object.keys(aliveState.filters).forEach(function(key) {
        if (aliveState.filters[key]) params.set(key, aliveState.filters[key]);
    });

    apiFetch(apiBase + '/user_portrait/fetchAlive?' + params.toString())
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (requestId !== aliveRequestId) return;
            var rows = res.data || [];
            aliveState.total = res.total || 0;
            renderAliveRows(rows);
            updateAlivePagination();
        })
        .catch(function() {
            if (requestId !== aliveRequestId) return;
            body.innerHTML = '<tr><td colspan="8"><div class="error-state"><i class="fas fa-exclamation-triangle"></i><p>加载失败</p></div></td></tr>';
        });
}

function renderAliveRows(rows) {
    var body = document.getElementById('aliveBody');
    if (!rows.length) {
        body.innerHTML = '<tr><td colspan="8"><div class="empty-state"><i class="fas fa-inbox"></i><p>暂无在线记录</p></div></td></tr>';
        return;
    }
    body.innerHTML = rows.map(function(row) {
        var regionRow = {
            ip_country: row.country,
            ip_region: row.province,
            ip_city: row.city,
            ip_isp: row.isp
        };
        var ipTag = '';
        if (row.alive_ip_node_id) {
            ipTag = '<span class="node-ip-tag">（' + escapeHtml(row.alive_ip_node_name || ('节点#' + row.alive_ip_node_id)) + '）</span>';
        }
        var ipHtml = detailIpCell(row.ip, ipTag);
        var nodeText = row.node_name || (row.node_id ? ('节点#' + row.node_id) : '-');
        return '<tr>'
            + '<td class="col-id">' + escapeHtml(row.id) + '</td>'
            + '<td class="col-user"><a href="javascript:void(0)" onclick="openUserDetail(' + parseInt(row.user_id, 10) + ')" style="color:#1890ff">' + escapeHtml(row.user_id) + '</a></td>'
            + '<td class="col-ip">' + ipHtml + '</td>'
            + '<td class="col-region">' + escapeHtml(regionText(regionRow)) + '</td>'
            + '<td>' + escapeHtml(providerLabel(row.provider)) + '</td>'
            + '<td>' + escapeHtml(nodeText) + '</td>'
            + '<td class="col-time">' + fmtTime(row.last_seen_at) + '</td>'
            + '<td class="col-actions"><a href="javascript:void(0)" class="danger-link" title="删除这条在线记录" onclick="deleteAliveRow(' + parseInt(row.id, 10) + ')"><i class="fas fa-trash"></i></a></td>'
            + '</tr>';
    }).join('');
}

function updateAlivePagination() {
    var totalPages = Math.ceil(aliveState.total / aliveState.pageSize) || 1;
    document.getElementById('aliveTotalInfo').textContent = '共 ' + aliveState.total + ' 条';
    document.getElementById('alivePageInfo').textContent = aliveState.current + '/' + totalPages;
    document.getElementById('alivePrevPage').disabled = aliveState.current <= 1;
    document.getElementById('aliveNextPage').disabled = aliveState.current >= totalPages;
}

function resetAliveFilters() {
    ['aliveDateRange', 'aliveUserId', 'aliveIp', 'aliveCountry', 'aliveCity', 'aliveIsp', 'aliveNode', 'aliveIpKind'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.value = '';
    });
    populateAliveRegionOptions();
    aliveState.current = 1;
    loadAliveData();
}

function deleteAliveRow(id) {
    if (!confirm('确认删除这条在线记录？此操作不可恢复。')) return;
    var params = new URLSearchParams();
    params.set('type', 'alive');
    params.set('id', id);
    apiFetch(apiBase + '/user_portrait/deleteRecord', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    }).then(function(r) { return r.json(); })
        .then(function() { loadAliveData(); })
        .catch(function() { alert('删除失败'); });
}

function clearAliveLogs() {
    var filters = buildAliveFilters();
    var message = Object.keys(filters).length
        ? '确认清除当前筛选条件下的在线记录？此操作不可恢复。'
        : '当前没有筛选条件，确认清除全部在线记录？此操作不可恢复。';
    if (!confirm(message)) return;

    var params = new URLSearchParams();
    Object.keys(filters).forEach(function(key) { params.set(key, filters[key]); });

    apiFetch(apiBase + '/user_portrait/clearAliveLogs', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    }).then(function(r) { return r.json(); })
        .then(function(res) {
            loadAliveData();
            alert('已清除 ' + (res.count || 0) + ' 条');
        })
        .catch(function() { alert('清除失败'); });
}

function loadLogData() {
    var requestId = ++logRequestId;
    var params = new URLSearchParams();
    params.set('current', state.current);
    params.set('pageSize', state.pageSize);
    params.set('sort', state.sort);
    params.set('sort_type', state.sortType);
    var filters = state.filters;
    Object.keys(filters).forEach(function(k) {
        if (filters[k]) params.set(k, filters[k]);
    });
    syncUrlFromState();

    var searchBtn = document.getElementById('searchBtn');
    searchBtn.disabled = true;
    searchBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>搜索中';

    document.getElementById('tableBody').innerHTML = '<tr><td colspan="7"><div class="loading"><i class="fas fa-spinner"></i><p>加载中...</p></div></td></tr>';

    apiFetch(apiBase + '/user_portrait/fetch?' + params.toString())
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (requestId !== logRequestId) return;
            state.total = res.total || 0;
            renderLogTable(res.data || []);
        })
        .catch(function(err) {
            if (requestId !== logRequestId) return;
            document.getElementById('tableBody').innerHTML = '<tr><td colspan="7"><div class="error-state"><i class="fas fa-exclamation-triangle"></i><p>加载失败</p></div></td></tr>';
        })
        .finally(function() {
            if (requestId === logRequestId) {
                searchBtn.disabled = false;
                searchBtn.innerHTML = '<i class="fas fa-search"></i>搜索';
            }
        });
}

var specialRegionMap = { '香港': '中国香港', '澳门': '中国澳门', '台湾': '中国台湾' };

function filterLink(filter, value, text) {
    return '<a href="javascript:void(0)" class="quick-filter" data-filter="' + filter +
        '" data-value="' + escapeHtml(value) + '">' + escapeHtml(text) + '</a>';
}

function regionParts(row) {
    var country = (row.ip_country || '').trim();
    var region = (row.ip_region || '').trim();
    var city = (row.ip_city || '').trim();
    var isp = (row.ip_isp || '').trim();
    var parts = [];

    // 港澳台单独显示，不按省市拼接
    var special = specialRegionMap[region] || specialRegionMap[country] || '';
    if (special) {
        var specialRegion = specialRegionMap[region] ? region : (specialRegionMap[country] ? country : '');
        parts.push({ filter: 'region', country: '中国', region: specialRegion, text: special });
        if (isp) parts.push({ filter: 'ip_isp', value: isp, text: isp });
        return parts;
    }

    // 中国大陆：省 + 市 + 运营商
    if (country === '中国') {
        // 直辖市的省和市同名（如 北京 北京），只显示一次
        var regionKey = region.replace(/(省|市)$/, '');
        var cityKey = city.replace(/(省|市|地区|自治州|盟)$/, '');
        if (region) parts.push({ filter: 'region', country: '中国', region: region, text: region });
        if (city && cityKey !== regionKey) parts.push({ filter: 'ip_city', value: city, text: city });
        if (isp) parts.push({ filter: 'ip_isp', value: isp, text: isp });
        return parts;
    }

    // 其他国家/地区：国家 + 运营商
    if (country) parts.push({ filter: 'country', country: country, text: country });
    if (isp) parts.push({ filter: 'ip_isp', value: isp, text: isp });
    return parts;
}

function regionCellHtml(row) {
    var parts = regionParts(row);
    if (!parts.length) return '<span class="text-muted">-</span>';
    return parts.map(function(part) {
        if (part.filter === 'region') {
            return '<a href="javascript:void(0)" class="quick-filter" data-filter="region" data-country="中国" data-region="' + escapeHtml(part.region) + '">' + escapeHtml(part.text) + '</a>';
        }
        if (part.filter === 'country') {
            return '<a href="javascript:void(0)" class="quick-filter" data-filter="country" data-country="' + escapeHtml(part.country) + '" data-region="">' + escapeHtml(part.text) + '</a>';
        }
        return filterLink(part.filter, part.value, part.text);
    }).join(' ');
}

function regionText(row) {
    var parts = regionParts(row);
    if (!parts.length) return '-';
    return parts.map(function(part) { return part.text; }).join(' ');
}

function regionSubText(info) {
    if (!info) return '';
    var text = regionText({
        ip_country: info.country,
        ip_region: info.region,
        ip_city: info.city,
        ip_isp: info.isp
    });
    return text === '-' ? '' : text;
}

function isOverseasLocation(country, region) {
    country = (country || '').trim();
    region = (region || '').trim();
    if (region === '香港' || region === '澳门' || region === '台湾') return true;
    if (country.indexOf('香港') !== -1 || country.indexOf('澳门') !== -1 || country.indexOf('台湾') !== -1) return true;
    if (country === '') return false;
    return country.indexOf('中国') === -1;
}

function mainlandProvinceKey(name) {
    var short = shortProvinceName((name || '').trim());
    return mainlandProvinceNames.indexOf(short) !== -1 ? short : '';
}

function renderLogTable(data) {
    var tbody = document.getElementById('tableBody');
    if (data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><i class="fas fa-inbox"></i><p>暂无数据</p></div></td></tr>';
        updatePagination();
        return;
    }
    var html = '';
    data.forEach(function(row) {
        var ip = row.ip || '';
        var ua = row.user_agent || '';
        var alive = row.alive_provinces || [];
        var aliveText = alive.length ? alive.join('、') : '';
        var nodeTag = '';
        if (row.node_ip_id) {
            nodeTag = '<span class="node-ip-tag">（' + escapeHtml(row.node_ip_name || ('节点#' + row.node_ip_id)) + '）</span>';
        }
        html += '<tr>'
            + '<td class="col-id">' + escapeHtml(row.id) + '</td>'
            + '<td class="col-user"><a href="javascript:void(0)" onclick="openUserDetail(' + parseInt(row.user_id, 10) + ')" style="color:#1890ff">' + escapeHtml(row.user_id) + '</a></td>'
            + '<td class="col-ip">' + (ip
                ? '<a href="javascript:void(0)" class="quick-filter" data-filter="ip" data-value="' + escapeHtml(ip) + '">' + escapeHtml(ip) + '</a>'
                  + '<a class="ip-lookup" href="' + escapeHtml(ipLookupUrl(ip)) + '" target="_blank" rel="noopener noreferrer" title="查询此 IP"><i class="fas fa-search"></i></a>'
                  + nodeTag
                : '-') + '</td>'
            + '<td class="col-region">' + regionCellHtml(row) + '</td>'
            + '<td class="alive-cell" title="' + escapeHtml(aliveText) + '">' + (aliveText ? escapeHtml(aliveText) : '<span class="text-muted">-</span>') + '</td>'
            + '<td class="user-agent-cell" title="' + escapeHtml(ua) + '">' + (ua ? '<a href="javascript:void(0)" class="quick-filter" data-filter="user_agent" data-value="' + escapeHtml(ua) + '">' + escapeHtml(truncate(ua, 40)) + '</a>' : '-') + '</td>'
            + '<td class="col-time">' + fmtTime(row.created_at) + '</td>'
            + '</tr>';
    });
    tbody.innerHTML = html;
    updatePagination();
}

function updatePagination() {
    var total = state.total;
    var page = state.current;
    var pageSize = state.pageSize;
    var totalPages = Math.ceil(total / pageSize) || 1;
    document.getElementById('paginationInfo').textContent = '共 ' + total + ' 条';
    document.getElementById('pageInfo').textContent = page + '/' + totalPages;
    document.getElementById('prevPage').disabled = page <= 1;
    document.getElementById('nextPage').disabled = page >= totalPages;
}

// =========== User detail ===========
var detailInited = false;
var detailData = null;

function initDetailTab() {
    if (detailInited) return;
    detailInited = true;
    document.getElementById('detailSearchBtn').addEventListener('click', searchDetail);
    document.getElementById('detailUserId').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') searchDetail();
    });
    document.getElementById('detailResolveBtn').addEventListener('click', resolveDetailIps);
    document.getElementById('detailIgnoreBtn').addEventListener('click', toggleDetailRiskIgnore);
    document.getElementById('detailClearSubBtn').addEventListener('click', function() {
        clearDetailRecords('sub');
    });
    document.getElementById('detailClearAliveBtn').addEventListener('click', function() {
        clearDetailRecords('alive');
    });
    document.getElementById('detailClearAllBtn').addEventListener('click', function() {
        clearDetailRecords('all');
    });
    document.getElementById('detailSummary').addEventListener('click', function(event) {
        var btn = event.target.closest('[data-detail-modal]');
        if (btn) openDetailModal(btn.getAttribute('data-detail-modal'));
    });
    ['detailOrdersModal', 'detailInvitesModal'].forEach(function(id) {
        var modal = document.getElementById(id);
        modal.addEventListener('click', function(event) {
            if (event.target === modal) closeDetailModal(id);
        });
    });
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeDetailModal('detailOrdersModal');
            closeDetailModal('detailInvitesModal');
        }
    });
    loadDetailSources();
    var params = new URLSearchParams(window.location.search);
    var userId = params.get('user_id');
    if (userId) {
        document.getElementById('detailUserId').value = userId;
    }
}

function loadDetailSources() {
    apiFetch(apiBase + '/user_portrait/getSettings')
        .then(function(r) { return r.json(); })
        .then(function(res) {
            var data = res.data || {};
            var providers = data.ip_providers || [];
            var enabled = data.ip_lookup_providers || providers.map(function(p) { return p.key; });
            var select = document.getElementById('detailResolveSource');
            var current = select.value;
            select.innerHTML = '';
            var local = document.createElement('option');
            local.value = 'local';
            local.textContent = '本地 IP 库';
            select.appendChild(local);
            providers.forEach(function(provider) {
                if (enabled.indexOf(provider.key) === -1) return;
                var option = document.createElement('option');
                option.value = 'provider:' + provider.key;
                option.textContent = provider.name;
                select.appendChild(option);
            });
            if (current) select.value = current;
        })
        .catch(function() {});
}

var detailResolving = false;

function resolveDetailIps() {
    if (detailResolving) return;
    var userId = parseInt(document.getElementById('detailUserId').value.trim(), 10);
    if (!userId || userId <= 0) {
        alert('请先查询用户');
        return;
    }
    var select = document.getElementById('detailResolveSource');
    var source = select.value || 'local';
    var label = select.options[select.selectedIndex] ? select.options[select.selectedIndex].textContent : '本地 IP 库';
    if (!confirm('确认用「' + label + '」重新定位该用户的订阅记录和在线记录？')) return;

    detailResolving = true;
    var btn = document.getElementById('detailResolveBtn');
    var status = document.getElementById('detailResolveStatus');
    btn.disabled = true;
    status.textContent = '准备中...';

    runResolve('sub', userId, source, 0, 0, 0, function() {
        runResolve('alive', userId, source, 0, 0, 0, function() {
            detailResolving = false;
            btn.disabled = false;
            status.textContent = '定位完成';
            searchDetail();
        });
    });
}

function runResolve(type, userId, source, lastId, doneCount, total, onDone) {
    var label = type === 'sub' ? '订阅记录' : '在线记录';
    var status = document.getElementById('detailResolveStatus');
    var params = new URLSearchParams();
    params.set('user_id', userId);
    params.set('type', type);
    params.set('source', source);
    params.set('last_id', lastId);
    params.set('limit', 200);

    apiFetch(apiBase + '/user_portrait/resolveUserIps', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    }).then(function(r) {
        if (r.ok) return r.json();
        return r.json().catch(function() { return {}; }).then(function(err) {
            throw new Error(err.message || ('HTTP ' + r.status));
        });
    }).then(function(res) {
        var data = res.data || {};
        if (data.total) total = data.total;
        var newDone = doneCount + (data.processed || 0);
        status.textContent = label + ' ' + newDone + (total ? ' / ' + total : '');
        if (data.done) {
            onDone();
        } else {
            runResolve(type, userId, source, data.last_id, newDone, total, onDone);
        }
    }).catch(function(err) {
        detailResolving = false;
        document.getElementById('detailResolveBtn').disabled = false;
        status.textContent = '定位失败：' + (err && err.message ? err.message : '请重试');
    });
}

function detailIpCell(ip, suffix) {
    if (!ip) return '-';
    return escapeHtml(ip)
        + '<a class="ip-lookup" href="' + escapeHtml(ipLookupUrl(ip)) + '" target="_blank" rel="noopener noreferrer" title="查询此 IP"><i class="fas fa-search"></i></a>'
        + (suffix || '');
}

function detailTip(shown, total) {
    total = total || shown;
    if (shown >= 200 && total > shown) {
        return '仅显示最近 ' + shown + ' 条，共 ' + total + ' 条';
    }
    return '共 ' + total + ' 条';
}

function searchDetail() {
    var input = document.getElementById('detailUserId');
    var userId = parseInt(input.value.trim(), 10);
    if (!userId || userId <= 0) {
        alert('请输入有效的用户 ID');
        return;
    }
    var btn = document.getElementById('detailSearchBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>查询中';

    apiFetch(apiBase + '/user_portrait/detail?user_id=' + userId)
        .then(function(r) {
            if (!r.ok) throw new Error('http ' + r.status);
            return r.json();
        })
        .then(function(res) {
            renderDetail(res.data || {});
        })
        .catch(function() {
            alert('查询失败，请确认用户 ID 是否正确');
        })
        .finally(function() {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-search"></i>查询';
        });
}

function setDetailIgnoreState(ignored) {
    var btn = document.getElementById('detailIgnoreBtn');
    if (!btn) return;
    btn.disabled = false;
    btn.setAttribute('data-ignored', ignored ? '1' : '0');
    if (ignored) {
        btn.className = 'btn btn-warning';
        btn.innerHTML = '<i class="fas fa-eye"></i>已忽略风险 · 点击恢复';
    } else {
        btn.className = 'btn btn-default';
        btn.innerHTML = '<i class="fas fa-eye-slash"></i>屏蔽风险筛查';
    }
}

function toggleDetailRiskIgnore() {
    var userId = parseInt(document.getElementById('detailUserId').value.trim(), 10);
    if (!userId) return;
    var btn = document.getElementById('detailIgnoreBtn');
    var wasIgnored = btn.getAttribute('data-ignored') === '1';

    var params = new URLSearchParams();
    params.set('user_id', userId);
    params.set('ignore', wasIgnored ? '0' : '1');

    btn.disabled = true;
    apiFetch(apiBase + '/user_portrait/toggleRiskIgnore', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    }).then(function(r) {
        if (r.ok) return r.json();
        return r.json().catch(function() { return {}; }).then(function(err) {
            throw new Error(err.message || ('HTTP ' + r.status));
        });
    }).then(function(res) {
        var ignored = !!(res && res.data && res.data.ignored);
        setDetailIgnoreState(ignored);
        riskRulesPromise = null;
        alert(ignored ? '已忽略该用户的风险筛查' : '已恢复该用户的风险筛查');
    }).catch(function(err) {
        setDetailIgnoreState(wasIgnored);
        alert('操作失败：' + (err && err.message ? err.message : '请重试'));
    });
}

function renderDetail(data) {
    detailData = data;
    var user = data.user || {};
    var subLogs = data.sub_logs || [];
    var aliveIps = data.alive_ips || [];
    setDetailIgnoreState(!!user.risk_ignore);

    document.getElementById('detailEmpty').style.display = 'none';
    document.getElementById('detailResult').style.display = '';

    var inviterValue = user.invite_user_id
        ? detailUserLink(user.invite_user_id) + ' ' + escapeHtml((data.inviter && data.inviter.email) || '')
        : '-';
    var summary = [
        { fields: [
            { pair: [
                { label: '用户ID', value: String(user.id || '-') },
                { label: '状态', value: user.banned ? '已封禁' : '正常' }
            ] },
            { label: '邮箱', value: user.email || '-' },
            { label: '邀请人', html: inviterValue }
        ] },
        { fields: [
            { label: '订阅计划', value: user.plan_name || '-' },
            { label: '权限组', value: user.group_name || '-' },
            { label: '到期时间', value: user.expired_at ? fmtTime(user.expired_at) : '-' },
            { pair: [
                { label: '余额', value: fmtMoney(user.balance) },
                { label: '佣金', value: fmtMoney(user.commission_balance) }
            ] }
        ] },
        { fields: [
            { label: '已用流量', value: fmtTraffic(user.used_traffic) },
            { label: '剩余流量', value: user.transfer_enable > 0 ? fmtTraffic(Math.max(user.transfer_enable - user.used_traffic, 0)) : '不限' },
            { label: '总流量', value: user.transfer_enable > 0 ? fmtTraffic(user.transfer_enable) : '不限' },
            { label: '在线设备', value: (parseInt(data.device_online, 10) || 0) + ' / ' + ((parseInt(data.device_limit, 10) || 0) > 0 ? parseInt(data.device_limit, 10) : '∞') }
        ] },
        { fields: [
            { label: '注册地', html: ipWithLocation(user.reg_ip, user.reg_ip_info) },
            { label: '注册时间', value: user.created_at ? fmtTime(user.created_at) : '-' },
            { label: '登录地', html: ipWithLocation(user.login_ip, user.login_ip_info) },
            { label: '最近登录', value: user.last_login_at ? fmtTime(user.last_login_at) : '-' }
        ] }
    ];
    document.getElementById('detailSummary').innerHTML = summary.map(function(card, cardIndex) {
        var inner = card.fields.map(function(field) {
            if (field.pair) {
                var pairs = field.pair.map(function(pair) {
                    return '<span class="pair">'
                        + '<span class="label">' + escapeHtml(pair.label) + '</span>'
                        + '<span class="value">' + escapeHtml(pair.value) + '</span>'
                        + '</span>';
                }).join('');
                return '<div class="summary-field summary-pairs">' + pairs + '</div>';
            }
            var lookup = field.ip
                ? '<a class="ip-lookup" href="' + escapeHtml(ipLookupUrl(field.ip)) + '" target="_blank" rel="noopener noreferrer" title="查询此 IP"><i class="fas fa-search"></i></a>'
                : '';
            var value = field.html !== undefined ? field.html : escapeHtml(field.value);
            return '<div class="summary-field">'
                + '<div class="label">' + escapeHtml(field.label) + '</div>'
                + '<div class="field-body">'
                + '<div class="value">' + value + lookup + '</div>'
                + (field.sub ? '<div class="sub">' + escapeHtml(field.sub) + '</div>' : '')
                + '</div></div>';
        }).join('');
        var actions = cardIndex === 0
            ? '<div class="detail-actions detail-actions-card">'
                + '<button class="btn btn-default btn-sm" data-detail-modal="detailOrdersModal"><i class="fas fa-receipt"></i>TA的订单<span class="detail-count" id="detailOrdersCount">0</span></button>'
                + '<button class="btn btn-default btn-sm" data-detail-modal="detailInvitesModal"><i class="fas fa-user-friends"></i>TA的邀请<span class="detail-count" id="detailInvitesCount">0</span></button>'
                + '</div>'
            : '';
        return '<div class="summary-card">' + inner + actions + '</div>';
    }).join('');

    renderDetailOrders(data);
    renderDetailInvites(data);

    document.getElementById('detailSubTip').textContent = detailTip(subLogs.length, data.sub_total);
    document.getElementById('detailAliveTip').textContent = detailTip(aliveIps.length, data.alive_total);
    document.getElementById('detailClearSubBtn').disabled = !(data.sub_total > 0);
    document.getElementById('detailClearAliveBtn').disabled = !(data.alive_total > 0);
    document.getElementById('detailClearAllBtn').disabled = !(data.sub_total > 0 || data.alive_total > 0);

    // 省份对比：只标记两侧不重叠的大陆省份
    var subProvinceSet = {};
    (data.sub_provinces || []).forEach(function(p) {
        var key = mainlandProvinceKey(p);
        if (key) subProvinceSet[key] = true;
    });
    var aliveProvinceSet = {};
    (data.alive_provinces || []).forEach(function(p) {
        var key = mainlandProvinceKey(p);
        if (key) aliveProvinceSet[key] = true;
    });

    var subBody = document.getElementById('detailSubBody');
    if (!subLogs.length) {
        subBody.innerHTML = '<tr><td colspan="5"><div class="empty-state"><i class="fas fa-inbox"></i><p>暂无订阅记录</p></div></td></tr>';
    } else {
        var nodeNames = data.node_names || data.alive_node_names || {};
        subBody.innerHTML = subLogs.map(function(row) {
            var ua = row.user_agent || '';
            var overseas = isOverseasLocation(row.ip_country, row.ip_region);
            var provinceKey = mainlandProvinceKey(row.ip_region);
            var diff = !overseas && provinceKey !== '' && !aliveProvinceSet[provinceKey];
            var rowClass = row.node_ip_id
                ? ''
                : (overseas ? ' class="overseas-row"' : (diff ? ' class="province-diff-row"' : ''));
            var ipTag = '';
            if (row.node_ip_id) {
                var nodeName = nodeNames[String(row.node_ip_id)];
                ipTag = '<span class="node-ip-tag">（' + escapeHtml(nodeName || ('节点#' + row.node_ip_id)) + '）</span>';
            }
            return '<tr' + rowClass + '>'
                + '<td class="col-ip">' + detailIpCell(row.ip, ipTag) + '</td>'
                + '<td class="col-region">' + escapeHtml(regionText(row)) + '</td>'
                + '<td class="user-agent-cell" title="' + escapeHtml(ua) + '">' + escapeHtml(ua ? truncate(ua, 60) : '-') + '</td>'
                + '<td class="col-time">' + fmtTime(row.created_at) + '</td>'
                + '<td class="col-actions"><a href="javascript:void(0)" class="danger-link" title="删除这条订阅记录" onclick="deleteDetailRecord(\'sub\', ' + parseInt(row.id, 10) + ')"><i class="fas fa-trash"></i></a></td>'
                + '</tr>';
        }).join('');
    }

    var aliveBody = document.getElementById('detailAliveBody');
    if (!aliveIps.length) {
        aliveBody.innerHTML = '<tr><td colspan="5"><div class="empty-state"><i class="fas fa-inbox"></i><p>暂无在线记录</p></div></td></tr>';
    } else {
        aliveBody.innerHTML = aliveIps.map(function(row) {
            var regionRow = {
                ip_country: row.country,
                ip_region: row.province,
                ip_city: row.city,
                ip_isp: row.isp
            };
            var overseas = isOverseasLocation(row.country, row.province);
            var provinceKey = mainlandProvinceKey(row.province);
            var diff = !overseas && provinceKey !== '' && !subProvinceSet[provinceKey];
            var isLan = row.provider === 'lan';
            var rowClass = isLan
                ? ''
                : (row.alive_ip_node_id
                    ? ''
                    : (overseas ? ' class="overseas-row"' : (diff ? ' class="province-diff-row"' : '')));
            var nodeNames = data.node_names || data.alive_node_names || {};
            var ipTag = '';
            if (row.alive_ip_node_id) {
                var nodeName = nodeNames[String(row.alive_ip_node_id)];
                ipTag = '<span class="node-ip-tag">（' + escapeHtml(nodeName || ('节点#' + row.alive_ip_node_id)) + '）</span>';
            }
            if (isLan) {
                ipTag += ' <span class="badge badge-muted">局域网</span>';
            }
            var ipHtml = detailIpCell(row.ip, ipTag);
            var reportNode = row.node_id
                ? (nodeNames[String(row.node_id)] || ('节点#' + row.node_id))
                : '-';
            return '<tr' + rowClass + '>'
                + '<td class="col-ip">' + ipHtml + '</td>'
                + '<td class="col-region">' + escapeHtml(regionText(regionRow)) + '</td>'
                + '<td class="col-node">' + escapeHtml(reportNode) + '</td>'
                + '<td class="col-time">' + fmtTime(row.last_seen_at)
                    + (row.online ? '<span class="badge badge-online">实时在线</span>' : '') + '</td>'
                + '<td class="col-actions"><a href="javascript:void(0)" class="danger-link" title="删除这条在线记录" onclick="deleteDetailRecord(\'alive\', ' + parseInt(row.id, 10) + ')"><i class="fas fa-trash"></i></a></td>'
                + '</tr>';
        }).join('');
    }
}

function deleteDetailRecord(type, id) {
    var label = type === 'sub' ? '订阅记录' : '在线记录';
    if (!confirm('确认删除这条' + label + '？此操作不可恢复。')) return;

    var params = new URLSearchParams();
    params.set('type', type);
    params.set('id', id);
    apiFetch(apiBase + '/user_portrait/deleteRecord', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    }).then(function(r) {
        if (!r.ok) throw new Error('http ' + r.status);
        return r.json();
    }).then(function() {
        searchDetail();
    }).catch(function() {
        alert('删除失败');
    });
}

function clearDetailRecords(type) {
    var userId = parseInt(document.getElementById('detailUserId').value.trim(), 10);
    if (!userId || userId <= 0) {
        alert('请先查询用户');
        return;
    }

    var label = type === 'sub' ? '订阅记录' : (type === 'alive' ? '在线记录' : '订阅记录和在线记录');
    var total = 0;
    if (detailData) {
        total = type === 'sub' ? (detailData.sub_total || 0) : (type === 'alive' ? (detailData.alive_total || 0) : ((detailData.sub_total || 0) + (detailData.alive_total || 0)));
    }
    if (total <= 0) {
        alert('没有可清除的' + label);
        return;
    }
    if (!confirm('确认清除该用户的全部' + label + '（共 ' + total + ' 条）？此操作不可恢复。')) return;

    var params = new URLSearchParams();
    params.set('user_id', userId);
    params.set('type', type);

    apiFetch(apiBase + '/user_portrait/clearUserRecords', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    }).then(function(r) {
        if (r.ok) return r.json();
        return r.json().catch(function() { return {}; }).then(function(err) {
            throw new Error(err.message || ('HTTP ' + r.status));
        });
    }).then(function(res) {
        alert('已清除 ' + (res.count || 0) + ' 条' + label);
        searchDetail();
    }).catch(function(err) {
        alert('清除失败：' + (err && err.message ? err.message : '请重试'));
    });
}

function searchLogs() {
    clearTimeout(filterDebounceTimer);
    state.current = 1;
    state.filters = buildFilters();
    renderFilterChips();
    loadLogData();
}

function filterByUser(userId) {
    document.getElementById('filterUserId').value = userId;
    state.current = 1;
    state.filters = buildFilters();
    renderFilterChips();
    loadLogData();
}

// 点击 User ID 直接切到「用户详情」并查询
function openUserDetail(userId) {
    var btn = document.querySelector('.tab-btn[data-tab="tabDetail"]');
    if (btn) btn.click();
    var input = document.getElementById('detailUserId');
    if (input) input.value = userId;
    searchDetail();
}

function quickFilter(key, value) {
    var controlId = filterControlMap[key];
    if (!controlId) return;
    var control = document.getElementById(controlId);
    if (!control) return;
    control.value = value;
    state.current = 1;
    state.filters = buildFilters();
    renderFilterChips();
    loadLogData();
}

function quickLocationFilter(country, region, isCountry) {
    var countryGroup = '';
    var area = '';
    if (country === '中国') {
        if (['香港', '澳门', '台湾'].indexOf(region) !== -1) {
            countryGroup = 'other';
            area = 'region:' + region;
        } else {
            countryGroup = 'mainland';
            area = isCountry ? '' : region;
        }
    } else if (country) {
        countryGroup = 'other';
        area = 'country:' + country;
    }
    if (!countryGroup) return;

    document.getElementById('filterCountry').value = countryGroup;
    populateRegionOptions(area);
    state.current = 1;
    state.filters = buildFilters();
    renderFilterChips();
    loadLogData();
}

function resetFilters() {
    clearTimeout(filterDebounceTimer);
    document.getElementById('filterDateRange').value = '';
    document.getElementById('filterUserId').value = '';
    document.getElementById('filterUserAgent').value = '';
    document.getElementById('filterIp').value = '';
    document.getElementById('filterCountry').value = '';
    populateRegionOptions('');
    document.getElementById('filterCity').value = '';
    document.getElementById('filterIsp').value = '';
    state.current = 1;
    state.filters = {};
    renderFilterChips();
    loadLogData();
}

// =========== Rules ===========
var editingRuleId = null;
var ruleOptions = null;
var ruleHelpPopover = null;
var activeRuleHelpIcon = null;

var RULE_HELP_CONTENT = {
    remark: {
        title: '备注',
        html: '<p>必填，用于在规则列表中识别和备注该规则。</p><p>不参与实际匹配。</p>'
    },
    sort: {
        title: '排序',
        html: '<p>必填，非负整数，数值越小优先级越高。</p><ul><li>同一条规则内所有已填写条件必须同时满足</li><li>每个节点按 sort、ID 顺序匹配，命中第一条规则后不再继续</li><li>白名单规则命中后跳过替换，不再匹配后续规则</li></ul>'
    },
    user_id: {
        title: '匹配 User ID',
        html: '<p>默认精确匹配用户 ID，留空表示不限制。</p><ul><li>多个条件用英文逗号 <code>,</code> 分隔，表示 OR，例如 <code>123,456</code></li><li>支持数字比较：<code>&gt;</code>、<code>&lt;</code>、<code>&gt;=</code>、<code>&lt;=</code>，例如 <code>&lt;=17545</code></li><li>支持 <code>NOT:</code> 取反，例如 <code>NOT:5</code></li></ul>'
    },
    user_agent: {
        title: '匹配 User-Agent',
        html: '<p>默认模糊包含匹配，不区分大小写，留空表示不限制。</p><ul><li>多个条件用英文逗号 <code>,</code> 分隔，表示 OR，例如 <code>curl/, Wget/</code></li><li><code>FULL:</code> 表示完整精确匹配，例如 <code>FULL:clash</code></li><li><code>NOT:</code> 表示取反，例如 <code>NOT:curl/</code></li><li>不支持 <code>OR</code> 关键字，多个条件必须使用逗号</li></ul>'
    },
    country: {
        title: '匹配 国家',
        html: '<p>默认按 IP 定位结果精确匹配国家，留空表示不限制。</p><ul><li>多个值用英文逗号分隔表示 OR，例如 <code>中国,美国</code></li><li>支持 <code>NOT:</code> 取反，例如 <code>NOT:中国</code></li><li>模拟匹配时需要单独填写国家，不会根据 IP 自动推算</li></ul>'
    },
    region: {
        title: '匹配 省份',
        html: '<p>默认按 IP 定位结果精确匹配省份，留空表示不限制。</p><ul><li>多个值用英文逗号分隔表示 OR，例如 <code>广东,香港</code></li><li>支持 <code>NOT:</code> 取反，例如 <code>NOT:广东</code></li><li>模拟匹配时需要单独填写省份</li></ul>'
    },
    city: {
        title: '匹配 城市',
        html: '<p>默认按 IP 定位结果精确匹配城市，留空表示不限制。</p><ul><li>多个值用英文逗号分隔表示 OR，例如 <code>深圳,广州</code></li><li>支持 <code>NOT:</code> 取反，例如 <code>NOT:深圳</code></li><li>模拟匹配时需要单独填写城市</li></ul>'
    },
    isp: {
        title: '匹配 运营商',
        html: '<p>默认模糊包含匹配，不区分大小写，留空表示不限制。</p><ul><li>支持 <code>AND</code>、<code>OR</code> 和括号，<code>AND</code> 优先级高于 <code>OR</code></li><li>示例：<code>阿里 OR 腾讯 OR 亚马逊</code>、<code>(阿里 OR 腾讯) AND NOT:亚马逊</code></li><li><code>NOT:</code> 表示取反匹配</li><li><code>FULL:</code> 表示完整精确匹配，例如 <code>FULL:中国电信</code></li><li>不能使用逗号，多个条件必须使用 <code>OR</code>；<code>FULL:</code> 不能直接作用于括号表达式</li></ul>'
    },
    ip_cidr: {
        title: '匹配 IP / IP段',
        html: '<p>直接按来源 IP 匹配单个 IP 或 CIDR 网段，留空表示不限制。</p><ul><li>支持 IPv4：<code>1.2.3.4</code>、<code>1.2.3.0/24</code></li><li>支持 IPv6：<code>2001:db8::1</code>、<code>2001:db8::/32</code></li><li>多个条件用英文逗号分隔表示 OR，例如 <code>1.2.3.0/24, 10.0.0.1</code></li><li>支持整体取反：<code>NOT:1.2.3.0/24</code></li><li>不支持 <code>OR</code> 关键字和 <code>FULL:</code></li><li>无效 IP/CIDR 在保存规则时会被拒绝</li><li>该条件与定位条件、运营商条件等共同按 AND 匹配</li></ul>'
    },
    original_host: {
        title: '原 Host',
        html: '<p>匹配节点原始 Host，留空表示替换所有节点。</p><ul><li>必须是合法域名或 IP，按完全相等匹配</li><li>不支持通配符、逗号 OR、<code>NOT:</code>、<code>FULL:</code></li><li>示例：<code>sg.example.com</code>、<code>1.2.3.4</code></li></ul>'
    },
    replace_host: {
        title: '替换 Host',
        html: '<p>类型为「替换 Host」时必填，命中规则后节点 Host 会替换为该值。</p><ul><li>必须是合法域名或 IP</li><li>不能带协议、端口和路径</li><li>白名单类型不需要填写</li></ul>'
    },
    replace_port: {
        title: '替换端口',
        html: '<p>可选，命中规则后替换节点端口。</p><ul><li>必须是 1-65535 的整数</li><li>留空表示保留原端口</li><li>白名单类型不需要填写</li></ul>'
    },
    type: {
        title: '类型',
        html: '<p>控制规则命中后的行为。</p><ul><li><strong>替换 Host</strong>：命中的节点替换 Host，并按需替换端口</li><li><strong>白名单（跳过替换）</strong>：命中的节点不做替换，并停止继续匹配后续规则</li></ul>'
    },
    enable: {
        title: '状态',
        html: '<p>控制规则是否参与订阅替换。</p><ul><li><strong>启用</strong>：参与匹配</li><li><strong>禁用</strong>：不参与匹配</li></ul>'
    }
};

function closeRuleHelp() {
    if (ruleHelpPopover && ruleHelpPopover.parentNode) {
        ruleHelpPopover.parentNode.removeChild(ruleHelpPopover);
    }
    if (activeRuleHelpIcon) {
        activeRuleHelpIcon.classList.remove('active');
    }
    ruleHelpPopover = null;
    activeRuleHelpIcon = null;
}

function showRuleHelp(icon) {
    var key = icon.getAttribute('data-help');
    var content = RULE_HELP_CONTENT[key];
    if (!content) return;
    closeRuleHelp();
    var popover = document.createElement('div');
    popover.className = 'rule-help-popover';
    popover.innerHTML = '<div class="rule-help-title">' + content.title + '</div>' + content.html;
    document.body.appendChild(popover);
    popover.style.width = Math.min(340, window.innerWidth - 24) + 'px';
    var rect = icon.getBoundingClientRect();
    var popRect = popover.getBoundingClientRect();
    var left = Math.min(rect.left, window.innerWidth - popRect.width - 12);
    left = Math.max(12, left);
    var top = rect.bottom + 8;
    if (top + popRect.height > window.innerHeight - 12) {
        top = Math.max(12, rect.top - popRect.height - 8);
    }
    popover.style.left = left + 'px';
    popover.style.top = top + 'px';
    icon.classList.add('active');
    ruleHelpPopover = popover;
    activeRuleHelpIcon = icon;
}

document.addEventListener('click', function(e) {
    var icon = e.target && e.target.closest ? e.target.closest('.rule-help-icon') : null;
    if (icon) {
        e.preventDefault();
        e.stopPropagation();
        if (activeRuleHelpIcon === icon) {
            closeRuleHelp();
        } else {
            showRuleHelp(icon);
        }
        return;
    }
    if (ruleHelpPopover && e.target && e.target.closest && !e.target.closest('.rule-help-popover')) {
        closeRuleHelp();
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeRuleHelp();
    }
});

window.addEventListener('resize', closeRuleHelp);
window.addEventListener('scroll', function(e) {
    if (!ruleHelpPopover) return;
    if (e.target && ruleHelpPopover.contains(e.target)) return;
    closeRuleHelp();
}, true);

function ruleConditionTags(r) {
    var parts = [];
    if (r.user_agent) parts.push('UA: ' + displayRuleValue(r.user_agent));
    if (r.user_id) parts.push('UID: ' + displayRuleValue(r.user_id));
    if (r.ip_country) parts.push('国家: ' + displayRuleValue(r.ip_country));
    if (r.ip_region) parts.push('省份: ' + displayRuleValue(r.ip_region));
    if (r.ip_city) parts.push('城市: ' + displayRuleValue(r.ip_city));
    if (r.ip_isp) parts.push('运营商: ' + displayRuleValue(r.ip_isp));
    if (r.ip_cidr) parts.push('IP段: ' + displayRuleValue(r.ip_cidr));
    if (!parts.length) return '<span class="text-muted">不限制</span>';
    return '<div class="rule-condition-tags">' + parts.map(function(part) {
        return '<span class="rule-condition-tag">' + part + '</span>';
    }).join('') + '</div>';
}

function ruleResultHtml(r) {
    var original = r.original_host
        ? '<span class="server-host">' + escapeHtml(r.original_host) + '</span>'
        : '<span class="text-muted">全部节点</span>';
    if (parseInt(r.type) === 1) {
        return original + '<span class="rule-replace-arrow">→</span><span class="badge badge-success">白名单</span> <span class="text-muted">跳过替换</span>';
    }
    var target = '<span class="server-host">' + escapeHtml(r.replace_host || '') + '</span>'
        + (r.replace_port ? ':' + parseInt(r.replace_port, 10) : '');
    return original + '<span class="rule-replace-arrow">→</span>' + target;
}

function loadRules() {
    document.getElementById('rulesBody').innerHTML = '<tr><td colspan="6"><div class="loading"><i class="fas fa-spinner"></i><p>加载中...</p></div></td></tr>';
    apiFetch(apiBase + '/user_portrait/getRules')
        .then(function(r) { return r.json(); })
        .then(function(res) {
            var data = res.data || [];
            if (data.length === 0) {
                document.getElementById('rulesBody').innerHTML = '<tr><td colspan="6"><div class="empty-state"><i class="fas fa-inbox"></i><p>暂无规则</p></div></td></tr>';
                return;
            }
            var html = '';
            data.forEach(function(r) {
                html += '<tr>'
                    + '<td>' + parseInt(r.sort, 10) + '</td>'
                    + '<td>' + escapeHtml(r.remark || '') + '</td>'
                    + '<td>' + ruleConditionTags(r) + '</td>'
                    + '<td>' + ruleResultHtml(r) + '</td>'
                    + '<td>' + (r.enable ? '<span class="badge badge-enable">启用</span>' : '<span class="badge badge-disable">禁用</span>') + '</td>'
                    + '<td class="col-actions">'
                    + '<button class="btn btn-default btn-sm" onclick="editRule(' + r.id + ')"><i class="fas fa-edit"></i></button> '
                    + '<button class="btn btn-danger btn-sm" onclick="deleteRule(' + r.id + ')"><i class="fas fa-trash"></i></button>'
                    + '</td></tr>';
            });
            document.getElementById('rulesBody').innerHTML = html;
        })
        .catch(function() {
            document.getElementById('rulesBody').innerHTML = '<tr><td colspan="6"><div class="error-state"><i class="fas fa-exclamation-triangle"></i><p>加载失败</p></div></td></tr>';
        });
}

function setRuleDatalist(datalist, values) {
    datalist.innerHTML = '';
    (values || []).forEach(function(value) {
        var option = document.createElement('option');
        option.value = String(value);
        datalist.appendChild(option);
    });
}

function fillRuleDatalist(input, datalist, values, selected) {
    input.value = selected || '';
    setRuleDatalist(datalist, values);
}

function updateRuleRegionDatalist() {
    if (!ruleOptions) return;
    var country = document.getElementById('ruleCountry').value.trim();
    setRuleDatalist(
        document.getElementById('ruleRegionOptions'),
        country === '中国' ? (ruleOptions.regions || []) : []
    );
}

function updateRuleCityDatalist() {
    if (!ruleOptions) return;
    var country = document.getElementById('ruleCountry').value.trim();
    var region = document.getElementById('ruleRegion').value.trim();
    setRuleDatalist(
        document.getElementById('ruleCityOptions'),
        country === '中国' && region ? ((ruleOptions.cities || {})[region] || []) : []
    );
}

function showRuleError(message) {
    var box = document.getElementById('ruleFormError');
    box.textContent = message || '';
    box.style.display = message ? 'block' : 'none';
}

function clearRuleError() {
    showRuleError('');
}

function updateRuleTypeFields(clearValues) {
    var type = document.getElementById('ruleType').value;
    var whitelist = type === '1';
    document.getElementById('ruleOriginalHostRow').style.display = whitelist ? 'none' : 'block';
    document.getElementById('ruleReplaceFields').style.display = whitelist ? 'none' : 'block';
    if (whitelist && clearValues) {
        document.getElementById('ruleOriginalHost').value = '';
        document.getElementById('ruleReplaceHost').value = '';
        document.getElementById('ruleReplacePort').value = '';
    }
}

function loadRuleOptions() {
    if (ruleOptions) {
        return Promise.resolve(ruleOptions);
    }
    return apiFetch(apiBase + '/user_portrait/getRuleOptions')
        .then(function(r) {
            return r.json().then(function(body) {
                if (!r.ok) throw new Error(body.message || '加载规则选项失败');
                return body;
            });
        })
        .then(function(res) {
            ruleOptions = res.data || { countries: [], regions: [], cities: {}, isps: [] };
            return ruleOptions;
        });
}

function openRuleModal(rule) {
    closeRuleHelp();
    editingRuleId = rule ? rule.id : null;
    document.getElementById('ruleModalTitle').textContent = rule ? '编辑规则' : '添加规则';
    document.getElementById('ruleId').value = rule ? rule.id : '';
    document.getElementById('ruleRemark').value = rule ? (rule.remark || '') : '';
    document.getElementById('ruleSort').value = rule ? (rule.sort || 0) : 0;
    document.getElementById('ruleUserAgent').value = rule ? (rule.user_agent || '') : '';
    document.getElementById('ruleUserId').value = rule ? (rule.user_id || '') : '';
    document.getElementById('ruleIpCidr').value = rule ? (rule.ip_cidr || '') : '';
    document.getElementById('ruleOriginalHost').value = rule ? (rule.original_host || '') : '';
    document.getElementById('ruleReplaceHost').value = rule ? (rule.replace_host || '') : '';
    document.getElementById('ruleReplacePort').value = rule ? (rule.replace_port || '') : '';
    document.getElementById('ruleType').value = rule ? (rule.type || 0) : 0;
    document.getElementById('ruleEnable').value = rule ? (rule.enable ? '1' : '0') : '1';
    clearRuleError();
    updateRuleTypeFields(false);

    document.getElementById('ruleModal').classList.add('show');
    loadRuleOptions().then(function(options) {
        fillRuleDatalist(
            document.getElementById('ruleCountry'),
            document.getElementById('ruleCountryOptions'),
            options.countries || [],
            rule ? (rule.ip_country || '') : ''
        );
        fillRuleDatalist(
            document.getElementById('ruleRegion'),
            document.getElementById('ruleRegionOptions'),
            options.regions || [],
            rule ? (rule.ip_region || '') : ''
        );
        fillRuleDatalist(
            document.getElementById('ruleCity'),
            document.getElementById('ruleCityOptions'),
            [],
            rule ? (rule.ip_city || '') : ''
        );
        fillRuleDatalist(
            document.getElementById('ruleIsp'),
            document.getElementById('ruleIspOptions'),
            options.isps || [],
            rule ? (rule.ip_isp || '') : ''
        );
        updateRuleRegionDatalist();
        updateRuleCityDatalist();
    }).catch(function(err) {
        showRuleError(err && err.message ? err.message : '加载规则选项失败');
    });
}

function closeRuleModal() {
    closeRuleHelp();
    document.getElementById('ruleModal').classList.remove('show');
}

function editRule(id) {
    apiFetch(apiBase + '/user_portrait/getRules')
        .then(function(r) { return r.json(); })
        .then(function(res) {
            var rules = res.data || [];
            var rule = rules.find(function(r) { return r.id === id; });
            if (rule) openRuleModal(rule);
        });
}

function deleteRule(id) {
    if (!confirm('确认删除此规则？')) return;
    apiFetch(apiBase + '/user_portrait/dropRule', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id })
    }).then(function(r) { return r.json(); })
    .then(function() { loadRules(); })
    .catch(function() { alert('删除失败'); });
}

document.getElementById('addRuleBtn').addEventListener('click', function() { openRuleModal(null); });
document.getElementById('ruleCountry').addEventListener('input', function() {
    updateRuleRegionDatalist();
    updateRuleCityDatalist();
});
document.getElementById('ruleRegion').addEventListener('input', function() {
    updateRuleCityDatalist();
});
document.getElementById('ruleType').addEventListener('change', function() {
    updateRuleTypeFields(true);
});

document.getElementById('saveRuleBtn').addEventListener('click', function() {
    clearRuleError();
    var type = parseInt(document.getElementById('ruleType').value, 10);
    var data = {
        id: editingRuleId || null,
        remark: document.getElementById('ruleRemark').value.trim(),
        sort: parseInt(document.getElementById('ruleSort').value, 10) || 0,
        user_agent: document.getElementById('ruleUserAgent').value.trim() || null,
        user_id: document.getElementById('ruleUserId').value.trim() || null,
        ip_country: document.getElementById('ruleCountry').value.trim() || null,
        ip_region: document.getElementById('ruleRegion').value.trim() || null,
        ip_city: document.getElementById('ruleCity').value.trim() || null,
        ip_isp: document.getElementById('ruleIsp').value || null,
        ip_cidr: document.getElementById('ruleIpCidr').value.trim() || null,
        original_host: type === 1 ? null : (document.getElementById('ruleOriginalHost').value.trim() || null),
        replace_host: type === 1 ? null : (document.getElementById('ruleReplaceHost').value.trim() || null),
        replace_port: type === 1 ? null : (parseInt(document.getElementById('ruleReplacePort').value, 10) || null),
        type: type,
        enable: parseInt(document.getElementById('ruleEnable').value, 10)
    };

    if (!data.remark) {
        showRuleError('备注不能为空');
        return;
    }
    if (type === 0 && !data.replace_host) {
        showRuleError('替换 Host 不能为空');
        return;
    }
    if (data.replace_port !== null && (data.replace_port < 1 || data.replace_port > 65535)) {
        showRuleError('替换端口必须在 1-65535 之间');
        return;
    }

    var btn = document.getElementById('saveRuleBtn');
    var originalText = btn.textContent;
    btn.disabled = true;
    btn.textContent = '保存中...';

    apiFetch(apiBase + '/user_portrait/saveRule', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    }).then(function(r) {
        return r.json().then(function(body) {
            if (!r.ok) throw new Error(firstApiError(body, '保存失败'));
            return body;
        });
    }).then(function() {
        closeRuleModal();
        loadRules();
    }).catch(function(err) {
        showRuleError(err && err.message ? err.message : '保存失败');
    }).finally(function() {
        btn.disabled = false;
        btn.textContent = originalText;
    });
});

function openRuleTestModal() {
    document.getElementById('ruleTestError').style.display = 'none';
    document.getElementById('ruleTestResult').textContent = '填写条件后点击「开始模拟」';
    document.getElementById('ruleTestModal').classList.add('show');
}

function closeRuleTestModal() {
    document.getElementById('ruleTestModal').classList.remove('show');
}

document.getElementById('testRuleBtn').addEventListener('click', openRuleTestModal);
document.getElementById('runRuleTestBtn').addEventListener('click', function() {
    var errorBox = document.getElementById('ruleTestError');
    var resultBox = document.getElementById('ruleTestResult');
    errorBox.style.display = 'none';
    resultBox.textContent = '正在模拟...';

    var host = document.getElementById('testHost').value.trim();
    if (!host) {
        errorBox.textContent = '请输入原 Host';
        errorBox.style.display = 'block';
        resultBox.textContent = '填写条件后点击「开始模拟」';
        return;
    }

    var data = {
        user_id: document.getElementById('testUserId').value.trim() || null,
        user_agent: document.getElementById('testUserAgent').value.trim() || null,
        ip_country: document.getElementById('testCountry').value.trim() || null,
        ip_region: document.getElementById('testRegion').value.trim() || null,
        ip_city: document.getElementById('testCity').value.trim() || null,
        ip_isp: document.getElementById('testIsp').value.trim() || null,
        ip: document.getElementById('testIp').value.trim() || null,
        original_host: host,
        port: parseInt(document.getElementById('testPort').value, 10) || null
    };

    var btn = document.getElementById('runRuleTestBtn');
    var originalText = btn.textContent;
    btn.disabled = true;
    btn.textContent = '模拟中...';

    apiFetch(apiBase + '/user_portrait/testRule', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    }).then(function(r) {
        return r.json().then(function(body) {
            if (!r.ok) throw new Error(firstApiError(body, '模拟失败'));
            return body;
        });
    }).then(function(res) {
        var result = res.data || {};
        if (!result.matched) {
            resultBox.innerHTML = '<span class="text-muted">未命中任何规则</span>';
            return;
        }
        var rule = result.rule || {};
        var original = result.original || {};
        var target = result.result || {};
        var originalTextValue = escapeHtml(original.host || '') + (original.port ? ':' + parseInt(original.port, 10) : '');
        var targetTextValue = escapeHtml(target.host || '') + (target.port ? ':' + parseInt(target.port, 10) : '');
        var lines = [];
        lines.push('命中规则：' + escapeHtml(rule.remark || ('规则#' + rule.id)));
        lines.push('排序：' + escapeHtml(rule.sort == null ? '-' : rule.sort));
        lines.push('原节点：' + originalTextValue);
        if (result.skipped) {
            lines.push('结果：<span class="badge badge-success">白名单</span> 跳过替换');
        } else {
            lines.push('替换后：' + targetTextValue);
        }
        resultBox.innerHTML = lines.join('<br>');
    }).catch(function(err) {
        errorBox.textContent = err && err.message ? err.message : '模拟失败';
        errorBox.style.display = 'block';
        resultBox.textContent = '填写条件后点击「开始模拟」';
    }).finally(function() {
        btn.disabled = false;
        btn.textContent = originalText;
    });
});

// =========== Tab switch data loading ===========
document.querySelectorAll('.tab-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var tab = this.getAttribute('data-tab');
        if (tab === 'tabAlive') loadAliveData();
        if (tab === 'tabDistribution') loadDistribution();
        if (tab === 'tabDetail') initDetailTab();
        if (tab === 'tabRules') loadRules();
        if (tab === 'tabRisk') loadRiskData();
        if (tab === 'tabSettings') initSettingsTab();
    });
});

// =========== Risk Screening ===========
var riskState = { current: 1, pageSize: 10, total: 0, ignoredTotal: 0, sort: 'risk_count', sortType: 'DESC' };
var riskRuleList = [];
var riskRuleMap = {};
var riskRulesPromise = null;

function riskRuleColorClass(color) {
    if (color === 'orange') return 'badge-orange';
    if (color === 'yellow') return 'badge-warning';
    return 'badge-danger';
}

function ensureRiskRules() {
    if (riskRulesPromise) return riskRulesPromise;
    riskRulesPromise = apiFetch(apiBase + '/user_portrait/getSettings')
        .then(function(r) { return r.json(); })
        .then(function(res) {
            var data = res.data || {};
            var all = data.risk_rules || [];
            riskRuleList = all.filter(function(rule) { return !!rule.enabled; });
            riskRuleMap = {};
            riskRuleList.forEach(function(rule) { riskRuleMap[rule.id] = rule; });
            return riskRuleList;
        })
        .catch(function() {
            riskRuleList = [];
            riskRuleMap = {};
            return [];
        });
    return riskRulesPromise;
}

function riskUserLink(userId) {
    openUserDetail(userId);
}

function loadRiskData() {
    ensureRiskRules().then(function(rules) {
        if (!rules.length) {
            riskState.total = 0;
            updateRiskPagination();
            document.getElementById('riskBody').innerHTML = '<tr><td colspan="5"><div class="empty-state"><i class="fas fa-shield-alt"></i><p>暂无启用的风险规则，请到设置里添加</p></div></td></tr>';
            return;
        }

        document.getElementById('riskBody').innerHTML = '<tr><td colspan="5"><div class="loading"><i class="fas fa-spinner"></i><p>加载中...</p></div></td></tr>';

        var params = new URLSearchParams();
        params.set('current', riskState.current);
        params.set('pageSize', riskState.pageSize);
        params.set('sort', riskState.sort);
        params.set('sort_type', riskState.sortType);

        apiFetch(apiBase + '/user_portrait/riskCheck?' + params.toString())
            .then(function(r) { return r.json(); })
            .then(function(res) {
                var data = res.data || [];
                riskState.total = res.total || 0;
                riskState.ignoredTotal = res.ignored_total || 0;
                updateRiskPagination();

                if (data.length === 0) {
                    document.getElementById('riskBody').innerHTML = '<tr><td colspan="5"><div class="empty-state"><i class="fas fa-check-circle"></i><p>未发现风险用户</p></div></td></tr>';
                    return;
                }

                var html = '';
                data.forEach(function(r) {
                    var tagIds = r.risk_tags || [];
                    var tagHtml = tagIds.map(function(id) {
                        var rule = riskRuleMap[id];
                        var text = rule ? rule.name : id;
                        var cls = riskRuleColorClass(rule ? rule.color : 'red');
                        return '<span class="badge ' + cls + '">' + escapeHtml(text) + '</span>';
                    }).join('');
                    var ignored = !!r.ignored;
                    if (ignored) {
                        tagHtml += '<span class="badge badge-muted">已忽略</span>';
                    }
                    var subRegions = (r.sub_regions || []).join('、');
                    var aliveRegions = (r.alive_provinces || []).join('、');
                    html += '<tr' + (ignored ? ' class="risk-ignored-row" title="该用户已忽略风险筛查，不发送通知"' : '') + '>'
                        + '<td><a href="javascript:void(0)" onclick="riskUserLink(' + parseInt(r.user_id, 10) + ')" style="color:#1890ff">' + escapeHtml(r.user_id) + '</a></td>'
                        + '<td><span class="risk-tags">' + tagHtml + '</span></td>'
                        + '<td><span class="risk-provinces" title="' + escapeHtml(subRegions) + '">' + (subRegions ? escapeHtml(subRegions) : '<span class="text-muted">-</span>') + '</span></td>'
                        + '<td>' + escapeHtml(r.ua_count || 0) + '</td>'
                        + '<td><span class="risk-provinces" title="' + escapeHtml(aliveRegions) + '">' + (aliveRegions ? escapeHtml(aliveRegions) : '<span class="text-muted">-</span>') + '</span></td>'
                        + '</tr>';
                });
                document.getElementById('riskBody').innerHTML = html;
            })
            .catch(function() {
                document.getElementById('riskBody').innerHTML = '<tr><td colspan="5"><div class="error-state"><i class="fas fa-exclamation-triangle"></i><p>加载失败</p></div></td></tr>';
            });
    });
}

function updateRiskPagination() {
    var pagination = document.getElementById('riskPagination');
    if (riskState.total === 0) { pagination.style.display = 'none'; return; }
    pagination.style.display = 'flex';
    var totalPages = Math.ceil(riskState.total / riskState.pageSize) || 1;
    var info = '\u5171 ' + riskState.total + ' \u6761';
    if (riskState.ignoredTotal > 0) {
        info += '\uff08\u5df2\u5ffd\u7565 ' + riskState.ignoredTotal + ' \u6761\uff09';
    }
    document.getElementById('riskTotalInfo').textContent = info;
    document.getElementById('riskPageInfo').textContent = riskState.current + '/' + totalPages;
    document.getElementById('riskPrevPage').disabled = riskState.current <= 1;
    document.getElementById('riskNextPage').disabled = riskState.current >= totalPages;
}

document.getElementById('clearBtn').addEventListener('click', function() {
    var filters = buildFilters();
    var message = Object.keys(filters).length
        ? '确认清除当前筛选条件下的 ' + (state.total || 0) + ' 条日志？此操作不可恢复。'
        : '当前没有筛选条件，确认清除全部订阅记录？此操作不可恢复。';
    if (!confirm(message)) return;
    var params = new URLSearchParams();
    Object.keys(filters).forEach(function(k) { params.set(k, filters[k]); });
    apiFetch(apiBase + '/user_portrait/clearLogs', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    }).then(function(r) { return r.json(); })
    .then(function() { loadLogData(); })
    .catch(function() { alert('清除失败'); });
});

// =========== Settings ===========
var settingsInited = false;
var rebuildRunning = false;
var settingsProviderOptions = [];
var settingsEnabledProviders = [];

function renderProviders() {
    var box = document.getElementById('providerList');
    if (!box) return;
    box.innerHTML = '';
    if (!settingsProviderOptions.length) {
        box.innerHTML = '<span class="text-muted" style="font-size:13px">暂无可用接口</span>';
        return;
    }
    settingsProviderOptions.forEach(function(provider) {
        var label = document.createElement('label');
        label.className = 'provider-item';
        var checked = settingsEnabledProviders.indexOf(provider.key) !== -1;
        label.innerHTML = '<input type="checkbox" value="' + escapeHtml(provider.key) + '"' + (checked ? ' checked' : '') + '> ' + escapeHtml(provider.name);
        box.appendChild(label);
    });
}

function collectProviders() {
    var keys = [];
    document.querySelectorAll('#providerList input[type="checkbox"]:checked').forEach(function(el) {
        keys.push(el.value);
    });
    return keys;
}

function selectedSource(name) {
    var checked = document.querySelector('input[name="' + name + '"]:checked');
    return checked ? checked.value : 'local';
}

function setSource(name, value) {
    document.querySelectorAll('input[name="' + name + '"]').forEach(function(el) {
        el.checked = el.value === (value === 'online' ? 'online' : 'local');
    });
}

var riskFieldList = [];
var riskRuleSeq = 0;

function riskOpOptions(type) {
    if (type === 'count' || type === 'number') {
        return [['>', '>'], ['>=', '>='], ['<', '<'], ['<=', '<='], ['=', '=']];
    }
    if (type === 'bool') {
        return [['is_true', '是']];
    }
    return [['contains', '包含'], ['equals', '等于'], ['starts_with', '前缀'], ['not_contains', '不包含'], ['not_equals', '不等于']];
}

function riskFieldMeta(key) {
    for (var i = 0; i < riskFieldList.length; i++) {
        if (riskFieldList[i].key === key) return riskFieldList[i];
    }
    return null;
}

var riskRuleDraft = [];
var riskEditIndex = -1;
var riskEditorRule = null;

function cloneRiskRule(rule) {
    return JSON.parse(JSON.stringify(rule || {}));
}

function normalizeDraftRule(rule) {
    rule = rule || {};
    var groups = [];
    if (rule.groups && rule.groups.length) {
        rule.groups.forEach(function(group) {
            groups.push({
                match: group.match === 'any' ? 'any' : 'all',
                conditions: (group.conditions || []).slice()
            });
        });
    } else if (rule.conditions && rule.conditions.length) {
        groups.push({
            match: rule.match === 'any' ? 'any' : 'all',
            conditions: rule.conditions.slice()
        });
    }
    if (!groups.length) {
        groups.push({ match: 'all', conditions: [] });
    }
    return {
        id: rule.id || '',
        name: rule.name || '',
        enabled: rule.enabled !== false,
        notify: rule.notify !== false,
        color: ['red', 'orange', 'yellow'].indexOf(rule.color) !== -1 ? rule.color : 'red',
        match: rule.match === 'any' ? 'any' : 'all',
        groups: groups
    };
}

function renderRiskRuleList() {
    var box = document.getElementById('riskRuleList');
    if (!box) return;
    box.innerHTML = '';
    if (!riskRuleDraft.length) {
        box.innerHTML = '<div class="text-muted" style="font-size:13px;padding:10px 0">暂无规则，点击右上角「添加规则」</div>';
        return;
    }
    riskRuleDraft.forEach(function(rule, index) {
        var row = document.createElement('div');
        row.className = 'risk-rule-row';

        var dot = document.createElement('span');
        dot.className = 'risk-color-dot dot-' + (['red', 'orange', 'yellow'].indexOf(rule.color) !== -1 ? rule.color : 'red');

        var name = document.createElement('span');
        name.className = 'risk-rule-row-name';
        name.textContent = rule.name || '未命名规则';

        var enabledLabel = document.createElement('label');
        enabledLabel.className = 'risk-type';
        var enabledInput = document.createElement('input');
        enabledInput.type = 'checkbox';
        enabledInput.checked = rule.enabled !== false;
        enabledInput.addEventListener('change', function() {
            if (riskRuleDraft[index]) riskRuleDraft[index].enabled = enabledInput.checked;
        });
        enabledLabel.appendChild(enabledInput);
        enabledLabel.appendChild(document.createTextNode(' 启用'));

        var editBtn = document.createElement('button');
        editBtn.type = 'button';
        editBtn.className = 'btn btn-default btn-sm';
        editBtn.innerHTML = '<i class="fas fa-edit"></i>编辑';
        editBtn.addEventListener('click', function() { editRiskRule(index); });

        var delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'btn btn-default btn-sm';
        delBtn.innerHTML = '<i class="fas fa-trash"></i>';
        delBtn.addEventListener('click', function() { deleteRiskRule(index); });

        row.appendChild(dot);
        row.appendChild(name);
        row.appendChild(enabledLabel);
        row.appendChild(editBtn);
        row.appendChild(delBtn);
        box.appendChild(row);
    });
}

function addRiskRuleDraft() {
    riskEditIndex = -1;
    riskEditorRule = null;
    openRiskEditor(normalizeDraftRule({
        id: 'rule' + Date.now() + (++riskRuleSeq),
        name: '',
        enabled: true,
        color: 'red',
        match: 'all'
    }));
}

function editRiskRule(index) {
    var rule = riskRuleDraft[index];
    if (!rule) return;
    riskEditIndex = index;
    openRiskEditor(normalizeDraftRule(cloneRiskRule(rule)));
}

function deleteRiskRule(index) {
    var rule = riskRuleDraft[index];
    if (!rule) return;
    if (!confirm('删除规则「' + (rule.name || '未命名规则') + '」？')) return;
    riskRuleDraft.splice(index, 1);
    renderRiskRuleList();
}

function openRiskEditor(rule) {
    riskEditorRule = rule;
    document.getElementById('riskEditorTitle').textContent = riskEditIndex === -1 ? '添加规则' : '编辑规则';
    document.getElementById('riskEditorName').value = rule.name || '';
    document.getElementById('riskEditorColor').value = rule.color || 'red';
    document.getElementById('riskEditorEnabled').checked = rule.enabled !== false;
    document.getElementById('riskEditorNotify').checked = rule.notify !== false;
    document.getElementById('riskEditorMatch').value = rule.match === 'any' ? 'any' : 'all';

    var box = document.getElementById('riskEditorGroups');
    box.innerHTML = '';
    (rule.groups || []).forEach(function(group) {
        box.appendChild(createRiskGroup(group));
    });
    if (!box.querySelector('.rr-group')) {
        box.appendChild(createRiskGroup({ match: 'all', conditions: [] }));
    }
    renumberRiskGroups(box);
    document.getElementById('riskRuleEditModal').classList.add('show');
}

function closeRiskEditor() {
    document.getElementById('riskRuleEditModal').classList.remove('show');
}

function cancelRiskEditor() {
    closeRiskEditor();
}

function confirmRiskEditor() {
    var name = document.getElementById('riskEditorName').value.trim();
    if (!name) {
        alert('请填写风险名称');
        return;
    }

    var groups = collectRiskEditorGroups();
    if (!groups.length) {
        alert('请至少添加一个条件');
        return;
    }

    var id = riskEditorRule && riskEditorRule.id ? riskEditorRule.id : '';
    if (!id || !/^[A-Za-z0-9_\-]{1,32}$/.test(id)) {
        id = 'rule' + Date.now() + (++riskRuleSeq);
    }

    var rule = {
        id: id,
        name: name,
        enabled: document.getElementById('riskEditorEnabled').checked,
        notify: document.getElementById('riskEditorNotify').checked,
        color: document.getElementById('riskEditorColor').value,
        match: document.getElementById('riskEditorMatch').value === 'any' ? 'any' : 'all',
        groups: groups
    };

    if (riskEditIndex >= 0 && riskRuleDraft[riskEditIndex]) {
        riskRuleDraft[riskEditIndex] = rule;
    } else {
        riskRuleDraft.push(rule);
    }
    closeRiskEditor();
    renderRiskRuleList();
}

function collectRiskEditorGroups() {
    var groups = [];
    var totalConditions = 0;
    document.querySelectorAll('#riskEditorGroups .rr-group').forEach(function(groupEl) {
        if (totalConditions >= 30) return;
        var groupMatch = groupEl.querySelector('.rr-group-match').value === 'any' ? 'any' : 'all';
        var conditions = [];
        groupEl.querySelectorAll('.rr-cond-row').forEach(function(rowEl) {
            if (totalConditions + conditions.length >= 30) return;
            var field = rowEl.querySelector('.cond-field').value;
            var op = rowEl.querySelector('.cond-op').value;
            var input = rowEl.querySelector('.cond-value');
            var meta = riskFieldMeta(field);
            if (!meta) return;
            var value = input.value;
            if (meta.type === 'count' || meta.type === 'number') {
                value = parseInt(value, 10) || 0;
            } else if (meta.type === 'bool') {
                value = '';
            } else {
                value = String(value).trim();
                if (!value) return;
            }
            conditions.push({ field: field, op: op, value: value });
        });
        if (!conditions.length) return;
        totalConditions += conditions.length;
        groups.push({ match: groupMatch, conditions: conditions });
    });
    return groups;
}

function createRiskGroup(group) {
    group = group || {};
    var card = document.createElement('div');
    card.className = 'rr-group';

    var head = document.createElement('div');
    head.className = 'rr-group-head';

    var title = document.createElement('span');
    title.className = 'rr-group-title';
    title.textContent = '组';

    var matchSel = document.createElement('select');
    matchSel.className = 'rr-group-match';
    [['all', '全部满足'], ['any', '任一满足']].forEach(function(item) {
        var opt = document.createElement('option');
        opt.value = item[0];
        opt.textContent = item[1];
        matchSel.appendChild(opt);
    });
    matchSel.value = group.match === 'any' ? 'any' : 'all';

    var delBtn = document.createElement('button');
    delBtn.type = 'button';
    delBtn.className = 'btn btn-default btn-sm';
    delBtn.title = '删除条件组';
    delBtn.innerHTML = '<i class="fas fa-trash"></i>';
    delBtn.addEventListener('click', function() {
        var container = card.parentNode;
        if (container) container.removeChild(card);
        renumberRiskGroups(container);
    });

    head.appendChild(title);
    head.appendChild(matchSel);
    head.appendChild(delBtn);

    var conds = document.createElement('div');
    conds.className = 'rr-group-conditions';
    var initial = (group.conditions && group.conditions.length)
        ? group.conditions
        : [{ field: 'sub_province_count', op: '>=', value: 3 }];
    initial.forEach(function(cond) {
        conds.appendChild(createRiskCondition(cond));
    });

    var addBtn = document.createElement('button');
    addBtn.type = 'button';
    addBtn.className = 'btn btn-default btn-sm';
    addBtn.style.marginTop = '8px';
    addBtn.innerHTML = '<i class="fas fa-plus"></i>添加条件';
    addBtn.addEventListener('click', function() {
        if (conds.querySelectorAll('.rr-cond-row').length >= 10) {
            alert('每组最多 10 个条件');
            return;
        }
        conds.appendChild(createRiskCondition({ field: 'sub_province_count', op: '>=', value: 3 }));
    });

    card.appendChild(head);
    card.appendChild(conds);
    card.appendChild(addBtn);
    return card;
}

function renumberRiskGroups(container) {
    if (!container || !container.querySelectorAll) return;
    var groups = container.querySelectorAll('.rr-group');
    for (var i = 0; i < groups.length; i++) {
        var title = groups[i].querySelector('.rr-group-title');
        if (title) title.textContent = '\u7ec4 ' + (i + 1);
    }
}

function createRiskCondition(cond) {
    cond = cond || {};
    var row = document.createElement('div');
    row.className = 'risk-rule-cond rr-cond-row';

    var fieldSel = document.createElement('select');
    fieldSel.className = 'cond-field';
    riskFieldList.forEach(function(field) {
        var opt = document.createElement('option');
        opt.value = field.key;
        opt.textContent = field.label;
        fieldSel.appendChild(opt);
    });
    if (cond.field && riskFieldMeta(cond.field)) {
        fieldSel.value = cond.field;
    }

    var opSel = document.createElement('select');
    opSel.className = 'cond-op';

    var valueInput = document.createElement('input');
    valueInput.className = 'cond-value';

    function refreshOps() {
        var meta = riskFieldMeta(fieldSel.value) || { type: 'string' };
        var ops = riskOpOptions(meta.type);
        var current = opSel.value;
        opSel.innerHTML = '';
        ops.forEach(function(item) {
            var opt = document.createElement('option');
            opt.value = item[0];
            opt.textContent = item[1];
            opSel.appendChild(opt);
        });
        var found = ops.some(function(item) { return item[0] === current; });
        opSel.value = found ? current : ops[0][0];

        if (meta.type === 'count') {
            valueInput.type = 'number';
            valueInput.min = '0';
            valueInput.max = '999';
            valueInput.disabled = false;
            if (valueInput.value === '') valueInput.value = '3';
        } else if (meta.type === 'number') {
            valueInput.type = 'number';
            valueInput.min = '0';
            valueInput.max = '';
            valueInput.disabled = false;
            if (valueInput.value === '') valueInput.value = '0';
        } else if (meta.type === 'bool') {
            valueInput.type = 'text';
            valueInput.value = '';
            valueInput.disabled = true;
        } else {
            valueInput.type = 'text';
            valueInput.disabled = false;
        }
    }

    fieldSel.addEventListener('change', refreshOps);
    refreshOps();

    if (cond.op) {
        for (var i = 0; i < opSel.options.length; i++) {
            if (opSel.options[i].value === cond.op) {
                opSel.value = cond.op;
                break;
            }
        }
    }
    if (cond.value !== undefined && cond.value !== null && cond.value !== '') {
        valueInput.value = String(cond.value);
    }

    var delBtn = document.createElement('button');
    delBtn.type = 'button';
    delBtn.className = 'btn btn-default btn-sm';
    delBtn.title = '删除条件';
    delBtn.innerHTML = '<i class="fas fa-times"></i>';
    delBtn.addEventListener('click', function() {
        row.parentNode.removeChild(row);
    });

    row.appendChild(fieldSel);
    row.appendChild(opSel);
    row.appendChild(valueInput);
    row.appendChild(delBtn);
    return row;
}

var riskDefInited = false;

function initRiskDefinition() {
    if (riskDefInited) return;
    riskDefInited = true;
    document.getElementById('riskDefinitionBtn').addEventListener('click', openRiskRuleModal);
    document.getElementById('riskIgnoreBtn').addEventListener('click', openRiskIgnoreModal);
    document.getElementById('restoreAllIgnoreBtn').addEventListener('click', restoreAllIgnoredUsers);
    document.getElementById('ignorePrevPage').addEventListener('click', function() {
        if (ignoreState.current > 1) {
            ignoreState.current--;
            loadIgnoredUsers();
        }
    });
    document.getElementById('ignoreNextPage').addEventListener('click', function() {
        var totalPages = Math.ceil(ignoreState.total / ignoreState.pageSize);
        if (ignoreState.current < totalPages) {
            ignoreState.current++;
            loadIgnoredUsers();
        }
    });
    document.getElementById('addRiskRuleBtn').addEventListener('click', addRiskRuleDraft);
    document.getElementById('riskRuleSaveBtn').addEventListener('click', saveRiskRuleSettings);
    document.getElementById('riskEditorConfirmBtn').addEventListener('click', confirmRiskEditor);
    document.getElementById('riskEditorAddGroup').addEventListener('click', function() {
        var box = document.getElementById('riskEditorGroups');
        if (box.querySelectorAll('.rr-group').length >= 5) {
            alert('每条规则最多 5 个条件组');
            return;
        }
        box.appendChild(createRiskGroup({ match: 'all', conditions: [] }));
        renumberRiskGroups(box);
    });
}

var ignoreState = { current: 1, pageSize: 20, total: 0 };

function openRiskIgnoreModal() {
    ignoreState.current = 1;
    document.getElementById('riskIgnoreModal').classList.add('show');
    loadIgnoredUsers();
}

function closeRiskIgnoreModal() {
    document.getElementById('riskIgnoreModal').classList.remove('show');
}

function loadIgnoredUsers() {
    var body = document.getElementById('ignoreBody');
    body.innerHTML = '<tr><td colspan="3"><div class="loading"><i class="fas fa-spinner"></i><p>加载中...</p></div></td></tr>';

    var params = new URLSearchParams();
    params.set('current', ignoreState.current);
    params.set('pageSize', ignoreState.pageSize);

    apiFetch(apiBase + '/user_portrait/ignoredUsers?' + params.toString())
        .then(function(r) { return r.json(); })
        .then(function(res) {
            var data = res.data || [];
            ignoreState.total = res.total || 0;

            var totalPages = Math.ceil(ignoreState.total / ignoreState.pageSize) || 1;
            if (ignoreState.current > totalPages) {
                ignoreState.current = totalPages;
                loadIgnoredUsers();
                return;
            }

            if (!data.length) {
                body.innerHTML = '<tr><td colspan="3"><div class="empty-state"><i class="fas fa-user-check"></i><p>暂无忽略用户</p></div></td></tr>';
                updateIgnorePagination();
                return;
            }

            body.innerHTML = data.map(function(row) {
                return '<tr>'
                    + '<td>' + escapeHtml(row.id) + '</td>'
                    + '<td>' + escapeHtml(row.email || '-') + '</td>'
                    + '<td><a href="javascript:void(0)" class="danger-link" onclick="restoreIgnoredUser(' + parseInt(row.id, 10) + ')"><i class="fas fa-rotate-left"></i>恢复</a></td>'
                    + '</tr>';
            }).join('');
            updateIgnorePagination();
        })
        .catch(function() {
            body.innerHTML = '<tr><td colspan="3"><div class="error-state"><i class="fas fa-exclamation-triangle"></i><p>加载失败</p></div></td></tr>';
        });
}

function updateIgnorePagination() {
    var pagination = document.getElementById('ignorePagination');
    var totalPages = Math.ceil(ignoreState.total / ignoreState.pageSize) || 1;
    document.getElementById('ignoreTotalInfo').textContent = '共 ' + ignoreState.total + ' 人';
    document.getElementById('ignorePageNum').textContent = ignoreState.current + '/' + totalPages;

    if (ignoreState.total <= ignoreState.pageSize) {
        pagination.style.display = 'none';
    } else {
        pagination.style.display = 'flex';
        document.getElementById('ignorePageInfo').textContent = '共 ' + ignoreState.total + ' 人';
        document.getElementById('ignorePrevPage').disabled = ignoreState.current <= 1;
        document.getElementById('ignoreNextPage').disabled = ignoreState.current >= totalPages;
    }
}

function restoreIgnoredUser(userId) {
    var params = new URLSearchParams();
    params.set('user_id', userId);

    apiFetch(apiBase + '/user_portrait/clearIgnoredUsers', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    }).then(function(r) {
        if (r.ok) return r.json();
        return r.json().catch(function() { return {}; }).then(function(err) {
            throw new Error(err.message || ('HTTP ' + r.status));
        });
    }).then(function() {
        loadIgnoredUsers();
        riskRulesPromise = null;
        loadRiskData();
    }).catch(function(err) {
        alert('恢复失败：' + (err && err.message ? err.message : '请重试'));
    });
}

function restoreAllIgnoredUsers() {
    if (ignoreState.total <= 0) return;
    if (!confirm('确认恢复全部被忽略的用户？')) return;

    var params = new URLSearchParams();
    params.set('all', '1');

    apiFetch(apiBase + '/user_portrait/clearIgnoredUsers', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    }).then(function(r) {
        if (r.ok) return r.json();
        return r.json().catch(function() { return {}; }).then(function(err) {
            throw new Error(err.message || ('HTTP ' + r.status));
        });
    }).then(function() {
        ignoreState.current = 1;
        loadIgnoredUsers();
        riskRulesPromise = null;
        loadRiskData();
    }).catch(function(err) {
        alert('恢复失败：' + (err && err.message ? err.message : '请重试'));
    });
}

function openRiskRuleModal() {
    apiFetch(apiBase + '/user_portrait/getSettings')
        .then(function(r) { return r.json(); })
        .then(function(res) {
            var data = res.data || {};
            riskFieldList = data.risk_fields || [];
            riskRuleDraft = (data.risk_rules || []).map(function(rule) {
                return normalizeDraftRule(rule);
            });
            renderRiskRuleList();
            document.getElementById('riskRuleModal').classList.add('show');
        })
        .catch(function() {
            alert('加载风险定义失败');
        });
}

function closeRiskRuleModal() {
    closeRiskEditor();
    document.getElementById('riskRuleModal').classList.remove('show');
}

function saveRiskRuleSettings() {
    if (!riskRuleDraft.length && !confirm('当前没有任何规则，保存后将清空全部风险规则，确定继续？')) {
        return;
    }

    var btn = document.getElementById('riskRuleSaveBtn');
    btn.disabled = true;

    var params = new URLSearchParams();
    params.set('risk_rules', JSON.stringify(riskRuleDraft));

    apiFetch(apiBase + '/user_portrait/saveRiskRules', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    }).then(function(r) {
        if (r.ok) return r.json();
        return r.json().catch(function() { return {}; }).then(function(err) {
            throw new Error(err.message || ('HTTP ' + r.status));
        });
    }).then(function() {
        closeRiskRuleModal();
        riskRulesPromise = null;
        loadRiskData();
        alert('保存成功');
    }).catch(function(err) {
        alert('保存失败：' + (err && err.message ? err.message : '请重试'));
    }).finally(function() {
        btn.disabled = false;
    });
}

function initSettingsTab() {
    if (settingsInited) return;
    settingsInited = true;
    document.getElementById('saveSettingsBtn').addEventListener('click', saveSettings);
    document.getElementById('resetSettingsBtn').addEventListener('click', function() {
        document.getElementById('settingIpLookup').value = defaultIpLookup;
        document.getElementById('settingIpDbV4').value = '';
        document.getElementById('settingIpDbV6').value = '';
        document.getElementById('settingIpDbMapV4').value = '';
        document.getElementById('settingIpDbMapV6').value = '';
        setSource('settingSourceV4', 'local');
        setSource('settingSourceV6', 'local');
        settingsEnabledProviders = settingsProviderOptions.map(function(p) { return p.key; });
        renderProviders();
        document.getElementById('testIpResult').textContent = '-';
    });
    document.getElementById('testIpBtn').addEventListener('click', testIpLocation);
    document.getElementById('rebuildBtnV4').addEventListener('click', function() { rebuildLocation(4); });
    document.getElementById('rebuildBtnV6').addEventListener('click', function() { rebuildLocation(6); });
    document.getElementById('settingIpLookup').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') saveSettings();
    });
    renderProviders();
    loadSettings();
}

function loadSettings() {
    apiFetch(apiBase + '/user_portrait/getSettings')
        .then(function(r) { return r.json(); })
        .then(function(res) {
            var data = res.data || {};
            var url = data.ip_lookup_url || defaultIpLookup;
            document.getElementById('settingIpLookup').value = url;
            document.getElementById('settingIpDbV4').value = data.ip_db_v4_path || '';
            document.getElementById('settingIpDbV6').value = data.ip_db_v6_path || '';
            document.getElementById('settingIpDbMapV4').value = data.ip_db_map_v4 || '';
            document.getElementById('settingIpDbMapV6').value = data.ip_db_map_v6 || '';
            setSource('settingSourceV4', data.ip_lookup_source_v4 || 'local');
            setSource('settingSourceV6', data.ip_lookup_source_v6 || 'local');
            settingsProviderOptions = data.ip_providers || [];
            settingsEnabledProviders = data.ip_lookup_providers || settingsProviderOptions.map(function(p) { return p.key; });
            renderProviders();
            ipLookupBase = url;
        })
        .catch(function() {});
}

function testIpLocation() {
    var ip = document.getElementById('testIpInput').value.trim();
    var resultBox = document.getElementById('testIpResult');
    if (!ip) {
        resultBox.textContent = '请输入 IP';
        return;
    }

    var params = new URLSearchParams();
    params.set('ip', ip);
    params.set('ip_db_v4_path', document.getElementById('settingIpDbV4').value.trim());
    params.set('ip_db_v6_path', document.getElementById('settingIpDbV6').value.trim());
    params.set('ip_db_map_v4', document.getElementById('settingIpDbMapV4').value.trim());
    params.set('ip_db_map_v6', document.getElementById('settingIpDbMapV6').value.trim());
    params.set('ip_lookup_source_v4', selectedSource('settingSourceV4'));
    params.set('ip_lookup_source_v6', selectedSource('settingSourceV6'));
    params.set('ip_lookup_providers', JSON.stringify(collectProviders()));

    resultBox.textContent = '测试中...';
    apiFetch(apiBase + '/user_portrait/testIpLocation', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    }).then(function(r) {
        if (r.ok) return r.json();
        return r.json().catch(function() { return {}; }).then(function(err) {
            throw new Error(err.message || ('HTTP ' + r.status));
        });
    }).then(function(res) {
        var d = res.data;
        if (!d) {
            resultBox.textContent = '无解析结果';
            return;
        }
        var text = [d.country, d.region, d.city, d.isp].filter(Boolean).join(' ');
        resultBox.textContent = text || '无解析结果';
    }).catch(function(err) {
        resultBox.textContent = '测试失败：' + (err && err.message ? err.message : '未知错误');
    });
}

function saveSettings() {
    var input = document.getElementById('settingIpLookup');
    var url = input.value.trim() || defaultIpLookup;
    var btn = document.getElementById('saveSettingsBtn');
    btn.disabled = true;

    var params = new URLSearchParams();
    params.set('ip_lookup_url', url);
    params.set('ip_db_v4_path', document.getElementById('settingIpDbV4').value.trim());
    params.set('ip_db_v6_path', document.getElementById('settingIpDbV6').value.trim());
    params.set('ip_db_map_v4', document.getElementById('settingIpDbMapV4').value.trim());
    params.set('ip_db_map_v6', document.getElementById('settingIpDbMapV6').value.trim());
    params.set('ip_lookup_source_v4', selectedSource('settingSourceV4'));
    params.set('ip_lookup_source_v6', selectedSource('settingSourceV6'));
    params.set('ip_lookup_providers', JSON.stringify(collectProviders()));
    apiFetch(apiBase + '/user_portrait/saveSettings', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    }).then(function(r) {
        if (r.ok) return r.json();
        return r.json().catch(function() { return {}; }).then(function(err) {
            throw new Error(err.message || ('HTTP ' + r.status));
        });
    }).then(function() {
        ipLookupBase = url;
        alert('保存成功');
    }).catch(function(err) {
        alert('保存失败：' + (err && err.message ? err.message : '请检查配置'));
    }).finally(function() {
        btn.disabled = false;
    });
}

function rebuildLocation(ipVersion) {
    if (rebuildRunning) return;
    if (!confirm('确认重建 IPv' + ipVersion + ' 缓存？将重新解析订阅记录和在线记录中的 IPv' + ipVersion + ' 归属地。')) return;

    rebuildRunning = true;
    var v4Btn = document.getElementById('rebuildBtnV4');
    var v6Btn = document.getElementById('rebuildBtnV6');
    var status = document.getElementById('rebuildStatus');
    v4Btn.disabled = true;
    v6Btn.disabled = true;
    status.textContent = '准备中...';

    var label = 'IPv' + ipVersion;
    runRebuildTable('sub', ipVersion, 0, 0, 0, function() {
        runRebuildTable('alive', ipVersion, 0, 0, 0, function() {
            rebuildRunning = false;
            v4Btn.disabled = false;
            v6Btn.disabled = false;
            status.textContent = label + ' 重建完成';
        });
    });
}

function rebuildFailed() {
    rebuildRunning = false;
    document.getElementById('rebuildBtnV4').disabled = false;
    document.getElementById('rebuildBtnV6').disabled = false;
}

function runRebuildTable(table, ipVersion, lastId, doneCount, total, onDone) {
    var label = 'IPv' + ipVersion + ' ' + (table === 'sub' ? '订阅记录' : '在线记录');
    var status = document.getElementById('rebuildStatus');
    var params = new URLSearchParams();
    params.set('table', table);
    params.set('ip_version', ipVersion);
    params.set('last_id', lastId);
    params.set('limit', 500);

    apiFetch(apiBase + '/user_portrait/rebuildLocation', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    }).then(function(r) {
        if (r.ok) return r.json();
        return r.json().catch(function() { return {}; }).then(function(err) {
            throw new Error(err.message || ('HTTP ' + r.status));
        });
    }).then(function(res) {
        var data = res.data || {};
        if (data.total) total = data.total;
        var newDone = doneCount + (data.processed || 0);
        status.textContent = label + ' ' + newDone + (total ? ' / ' + total : '');
        if (data.done) {
            onDone();
        } else {
            runRebuildTable(table, ipVersion, data.last_id, newDone, total, onDone);
        }
    }).catch(function(err) {
        rebuildFailed();
        status.textContent = '重建失败：' + (err && err.message ? err.message : '请重试');
    });
}

// =========== Init ===========
document.addEventListener('DOMContentLoaded', function() {
    initRiskDefinition();

    loadFilterOptions().then(function() {
        var params = new URLSearchParams(window.location.search);
        restoreStateFromUrl();
        renderFilterChips();
        loadLogData();
        if (params.get('tab') === 'detail' && params.get('user_id')) {
            openUserDetail(params.get('user_id'));
        }
    });

    document.getElementById('searchBtn').addEventListener('click', searchLogs);
    document.getElementById('resetBtn').addEventListener('click', resetFilters);

    ['filterUserId', 'filterUserAgent', 'filterIp', 'filterCity', 'filterIsp'].forEach(function(id) {
        var input = document.getElementById(id);
        input.addEventListener('input', scheduleLogSearch);
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                searchLogs();
            }
        });
    });
    ['filterDateRange', 'filterRegion', 'filterIsp'].forEach(function(id) {
        document.getElementById(id).addEventListener('change', searchLogs);
    });
    document.getElementById('filterCountry').addEventListener('change', function() {
        populateRegionOptions('');
        searchLogs();
    });

    document.getElementById('filterChips').addEventListener('click', function(e) {
        if (e.target.id === 'clearAllFilters') {
            resetFilters();
            return;
        }
        if (e.target.classList.contains('remove')) {
            var key = e.target.getAttribute('data-key');
            var controlId = filterControlMap[key];
            if (key === 'country_group') {
                document.getElementById(controlId).value = '';
                populateRegionOptions('');
            } else if (controlId) {
                document.getElementById(controlId).value = '';
            }
            searchLogs();
        }
    });

    document.getElementById('tableBody').addEventListener('click', function(e) {
        var link = e.target.closest('.quick-filter');
        if (!link) return;
        e.preventDefault();
        var filter = link.getAttribute('data-filter');
        if (filter === 'country' || filter === 'region') {
            quickLocationFilter(
                link.getAttribute('data-country') || '',
                link.getAttribute('data-region') || '',
                filter === 'country'
            );
        } else {
            quickFilter(filter, link.getAttribute('data-value'));
        }
    });

    document.getElementById('prevPage').addEventListener('click', function() {
        if (state.current > 1) { state.current--; loadLogData(); }
    });
    document.getElementById('nextPage').addEventListener('click', function() {
        var totalPages = Math.ceil(state.total / state.pageSize);
        if (state.current < totalPages) { state.current++; loadLogData(); }
    });
    document.getElementById('pageSizeSelect').addEventListener('change', function() {
        state.pageSize = parseInt(this.value);
        state.current = 1;
        loadLogData();
    });

    document.getElementById('aliveSearchBtn').addEventListener('click', function() {
        aliveState.current = 1;
        loadAliveData();
    });
    document.getElementById('aliveResetBtn').addEventListener('click', resetAliveFilters);
    document.getElementById('aliveClearBtn').addEventListener('click', clearAliveLogs);
    document.getElementById('aliveCountry').addEventListener('change', function() {
        populateAliveRegionOptions();
    });
    document.getElementById('alivePrevPage').addEventListener('click', function() {
        if (aliveState.current > 1) { aliveState.current--; loadAliveData(); }
    });
    document.getElementById('aliveNextPage').addEventListener('click', function() {
        var totalPages = Math.ceil(aliveState.total / aliveState.pageSize);
        if (aliveState.current < totalPages) { aliveState.current++; loadAliveData(); }
    });
    document.getElementById('alivePageSize').addEventListener('change', function() {
        aliveState.pageSize = parseInt(this.value, 10);
        aliveState.current = 1;
        loadAliveData();
    });
    document.querySelectorAll('.alive-sortable').forEach(function(th) {
        th.addEventListener('click', function() {
            var key = this.getAttribute('data-sort');
            if (aliveState.sort === key) {
                aliveState.sortType = aliveState.sortType === 'DESC' ? 'ASC' : 'DESC';
            } else {
                aliveState.sort = key;
                aliveState.sortType = 'DESC';
            }
            document.querySelectorAll('.alive-sortable').forEach(function(t) { t.classList.remove('active'); });
            this.classList.add('active');
            aliveState.current = 1;
            loadAliveData();
        });
    });

    document.getElementById('riskSearchBtn').addEventListener('click', function() {
        riskState.current = 1;
        loadRiskData();
    });
    document.getElementById('riskPrevPage').addEventListener('click', function() {
        if (riskState.current > 1) { riskState.current--; loadRiskData(); }
    });
    document.getElementById('riskNextPage').addEventListener('click', function() {
        var totalPages = Math.ceil(riskState.total / riskState.pageSize);
        if (riskState.current < totalPages) { riskState.current++; loadRiskData(); }
    });
    document.querySelectorAll('.risk-sortable').forEach(function(th) {
        th.addEventListener('click', function() {
            var key = this.getAttribute('data-sort');
            if (riskState.sort === key) {
                riskState.sortType = riskState.sortType === 'DESC' ? 'ASC' : 'DESC';
            } else {
                riskState.sort = key;
                riskState.sortType = 'DESC';
            }
            document.querySelectorAll('.risk-sortable').forEach(function(t) { t.classList.remove('active'); });
            this.classList.add('active');
            riskState.current = 1;
            loadRiskData();
        });
    });

    document.querySelectorAll('th.sortable').forEach(function(th) {
        th.addEventListener('click', function() {
            var key = this.getAttribute('data-sort');
            if (state.sort === key) {
                state.sortType = state.sortType === 'DESC' ? 'ASC' : 'DESC';
            } else {
                state.sort = key;
                state.sortType = 'DESC';
            }
            document.querySelectorAll('th.sortable').forEach(function(t) { t.classList.remove('active'); });
            this.classList.add('active');
            state.current = 1;
            loadLogData();
        });
    });
});
</script>
</body>
</html>
