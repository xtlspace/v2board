import generatePicker from 'antd/es/date-picker/generatePicker'
import dayjsGenerateConfig from 'rc-picker/es/generate/dayjs'

// antd v4 的 DatePicker 默认使用 moment，而项目统一使用 dayjs。
// 这里生成基于 dayjs 的 DatePicker / RangePicker，避免传入 dayjs 值时日历面板报错白屏。
const DatePicker = generatePicker(dayjsGenerateConfig)

export default DatePicker
