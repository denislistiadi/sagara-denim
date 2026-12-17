import type { Priority, Tone } from "@/types";

/** Bentuk tampilan kartu KPI yang sudah diformat. */
export interface KpiCardItem {
  label: string;
  value: string;
  unit?: string;
  icon: string;
  tone: Tone;
  subtext: string;
  trend?: string;
  trendDirection?: "up" | "down";
}

export interface OutputPoint {
  day: string;
  value: number;
}

export interface RejectPoint {
  label: string;
  value: number;
  color: string;
}

export interface PipelineStage {
  label: string;
  count: number;
  percent: number;
  icon: string;
  color: string;
}

export interface DeadlineItem {
  code: string;
  model: string;
  customer: string;
  deadline: string;
  priority: Priority;
  isOverdue?: boolean;
}

export interface StockItem {
  name: string;
  detail: string;
  stock: string;
  percent: number;
  status: "Habis" | "Kritis" | "Menipis" | "Aman";
}
